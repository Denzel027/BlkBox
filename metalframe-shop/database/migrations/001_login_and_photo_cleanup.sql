BEGIN;

CREATE TABLE public.login_throttle (
    throttle_key text PRIMARY KEY,
    attempts     integer NOT NULL DEFAULT 0,
    window_start timestamptz NOT NULL DEFAULT now(),
    locked_until timestamptz
);

CREATE FUNCTION public.fn_login_attempt(p_key text, p_limit integer) RETURNS boolean
LANGUAGE plpgsql SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
DECLARE
    entry login_throttle;
BEGIN
    INSERT INTO login_throttle (throttle_key) VALUES (p_key) ON CONFLICT DO NOTHING;
    SELECT * INTO entry FROM login_throttle WHERE throttle_key = p_key FOR UPDATE;
    IF entry.locked_until > now() THEN
        RETURN false;
    END IF;
    IF entry.locked_until IS NOT NULL OR entry.window_start < now() - interval '15 minutes' THEN
        entry.attempts := 0;
        entry.window_start := now();
    END IF;
    UPDATE login_throttle
    SET attempts = entry.attempts + 1,
        window_start = entry.window_start,
        locked_until = CASE WHEN entry.attempts + 1 >= p_limit THEN now() + interval '60 seconds' END
    WHERE throttle_key = p_key;
    RETURN true;
END $$;

CREATE FUNCTION public.fn_login_success(p_account text, p_source text) RETURNS void
LANGUAGE sql SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
    DELETE FROM login_throttle WHERE throttle_key = p_account;
    UPDATE login_throttle SET attempts = greatest(attempts - 1, 0), locked_until = NULL WHERE throttle_key = p_source;
$$;

CREATE FUNCTION public.fn_get_photo_path(p_customer_id integer, p_photo_id integer) RETURNS text
LANGUAGE sql STABLE SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
    SELECT file_path FROM photo
    WHERE photo_id = p_photo_id AND customer_id = metalframe_private.customer_id(p_customer_id);
$$;

ALTER TABLE public.photo ADD COLUMN unreferenced_since timestamptz;
CREATE INDEX ix_photo_unreferenced ON public.photo (unreferenced_since) WHERE unreferenced_since IS NOT NULL;

CREATE TABLE public.photo_delete_queue (
    queue_id     integer GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    file_path    text NOT NULL UNIQUE,
    queued_at    timestamptz NOT NULL DEFAULT now(),
    completed_at timestamptz
);

CREATE FUNCTION public.fn_photo_in_use(p_photo_id integer) RETURNS boolean
LANGUAGE sql SET search_path TO 'public', 'pg_temp' AS $$
    SELECT EXISTS (SELECT FROM cart_item WHERE photo_id = p_photo_id)
        OR EXISTS (SELECT FROM order_item WHERE photo_id = p_photo_id);
$$;

CREATE FUNCTION public.trg_fn_photo_reference() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
BEGIN
    IF TG_OP <> 'DELETE' THEN
        UPDATE photo SET unreferenced_since = NULL
        WHERE photo_id = NEW.photo_id AND unreferenced_since IS NOT NULL;
    END IF;
    IF TG_OP <> 'INSERT' THEN
        UPDATE photo SET unreferenced_since = now()
        WHERE photo_id = OLD.photo_id AND unreferenced_since IS NULL AND NOT fn_photo_in_use(OLD.photo_id);
    END IF;
    RETURN NULL;
END $$;

CREATE TRIGGER trg_cart_item_photo_reference AFTER INSERT OR DELETE OR UPDATE OF photo_id ON public.cart_item
FOR EACH ROW EXECUTE FUNCTION public.trg_fn_photo_reference();

CREATE TRIGGER trg_order_item_photo_reference AFTER INSERT OR DELETE OR UPDATE OF photo_id ON public.order_item
FOR EACH ROW EXECUTE FUNCTION public.trg_fn_photo_reference();

CREATE FUNCTION public.fn_purge_photos(p_grace_seconds integer, p_limit integer DEFAULT 500) RETURNS integer
LANGUAGE plpgsql SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
DECLARE
    candidate record;
    removed integer := 0;
BEGIN
    UPDATE photo p SET unreferenced_since = now()
    WHERE p.unreferenced_since IS NULL AND NOT fn_photo_in_use(p.photo_id);

    FOR candidate IN
        SELECT photo_id, file_path FROM photo
        WHERE unreferenced_since <= now() - make_interval(secs => p_grace_seconds)
        ORDER BY unreferenced_since
        LIMIT p_limit
        FOR UPDATE SKIP LOCKED
    LOOP
        IF fn_photo_in_use(candidate.photo_id) THEN
            UPDATE photo SET unreferenced_since = NULL WHERE photo_id = candidate.photo_id;
        ELSE
            INSERT INTO photo_delete_queue (file_path) VALUES (candidate.file_path) ON CONFLICT DO NOTHING;
            DELETE FROM photo WHERE photo_id = candidate.photo_id;
            removed := removed + 1;
        END IF;
    END LOOP;
    RETURN removed;
END $$;

CREATE FUNCTION public.fn_pending_photo_files() RETURNS TABLE (queue_id integer, file_path text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
    SELECT q.queue_id, q.file_path FROM photo_delete_queue q WHERE q.completed_at IS NULL ORDER BY q.queue_id;
$$;

CREATE FUNCTION public.fn_complete_photo_file(p_queue_id integer) RETURNS void
LANGUAGE sql SECURITY DEFINER SET search_path TO 'public', 'pg_temp' AS $$
    UPDATE photo_delete_queue SET completed_at = now() WHERE queue_id = p_queue_id;
$$;

ALTER TABLE public.login_throttle OWNER TO metalframe_owner;
ALTER TABLE public.photo_delete_queue OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_login_attempt(text, integer) OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_login_success(text, text) OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_get_photo_path(integer, integer) OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_photo_in_use(integer) OWNER TO metalframe_owner;
ALTER FUNCTION public.trg_fn_photo_reference() OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_purge_photos(integer, integer) OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_pending_photo_files() OWNER TO metalframe_owner;
ALTER FUNCTION public.fn_complete_photo_file(integer) OWNER TO metalframe_owner;

REVOKE ALL ON FUNCTION
    public.fn_login_attempt(text, integer),
    public.fn_login_success(text, text),
    public.fn_get_photo_path(integer, integer),
    public.fn_photo_in_use(integer),
    public.trg_fn_photo_reference(),
    public.fn_purge_photos(integer, integer),
    public.fn_pending_photo_files(),
    public.fn_complete_photo_file(integer)
FROM PUBLIC;

DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'role_worker') THEN
        CREATE ROLE role_worker NOLOGIN;
    END IF;
END $$;

GRANT USAGE ON SCHEMA public TO role_worker;
GRANT EXECUTE ON FUNCTION public.fn_login_attempt(text, integer), public.fn_login_success(text, text) TO role_auth;
GRANT EXECUTE ON FUNCTION public.fn_get_photo_path(integer, integer) TO role_customer;
GRANT EXECUTE ON FUNCTION public.fn_purge_photos(integer, integer), public.fn_pending_photo_files(), public.fn_complete_photo_file(integer) TO role_worker;

COMMIT;