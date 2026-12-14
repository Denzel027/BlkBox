BEGIN;
SET LOCAL ROLE metalframe_owner;

LOCK TABLE public.customer, public.admin IN SHARE ROW EXCLUSIVE MODE;
CREATE TABLE metalframe_private.login_identifier (identifier text PRIMARY KEY);
INSERT INTO metalframe_private.login_identifier
SELECT lower(email) FROM public.customer UNION ALL SELECT lower(username) FROM public.admin;

CREATE FUNCTION metalframe_private.reserve_login() RETURNS trigger
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
BEGIN
    IF TG_OP <> 'INSERT' THEN
        DELETE FROM metalframe_private.login_identifier
        WHERE identifier = lower(to_jsonb(OLD) ->> TG_ARGV[0]);
    END IF;
    IF TG_OP <> 'DELETE' THEN
        INSERT INTO metalframe_private.login_identifier VALUES (lower(to_jsonb(NEW) ->> TG_ARGV[0]));
    END IF;
    RETURN NULL;
END $$;
CREATE TRIGGER reserve_customer_login AFTER INSERT OR UPDATE OF email OR DELETE ON public.customer
FOR EACH ROW EXECUTE FUNCTION metalframe_private.reserve_login('email');
CREATE TRIGGER reserve_admin_login AFTER INSERT OR UPDATE OF username OR DELETE ON public.admin
FOR EACH ROW EXECUTE FUNCTION metalframe_private.reserve_login('username');

CREATE UNIQUE INDEX admin_login_username ON public.admin (lower(username));

CREATE FUNCTION public.fn_login_identity(identifier text)
RETURNS TABLE(kind text, id integer, display_name text, password_hash text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT 'customer', customer_id, fname::text, c.password_hash
    FROM public.customer c WHERE lower(email) = lower(identifier)
    UNION ALL
    SELECT 'admin', admin_id, username::text, a.password_hash
    FROM public.admin a WHERE lower(username) = lower(identifier)
$$;
REVOKE ALL ON FUNCTION public.fn_login_identity(text) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_login_identity(text) TO role_auth;

CREATE TABLE metalframe_private.admin_factor (
    admin_id integer PRIMARY KEY REFERENCES public.admin ON DELETE CASCADE,
    encrypted_seed text NOT NULL,
    last_step bigint NOT NULL,
    recovery_hashes text[] NOT NULL
);

CREATE FUNCTION public.fn_factor_seed(id integer) RETURNS text
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT encrypted_seed FROM metalframe_private.admin_factor WHERE admin_id = id
$$;

CREATE FUNCTION public.fn_consume_factor(id integer, step bigint, recovery text) RETURNS boolean
LANGUAGE sql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    WITH used AS (
        UPDATE metalframe_private.admin_factor
        SET last_step = coalesce(step, last_step),
            recovery_hashes = array_remove(recovery_hashes, recovery)
        WHERE admin_id = id AND
          ((recovery IS NULL AND step > last_step AND
            abs(step - floor(extract(epoch FROM clock_timestamp()) / 30)) <= 1)
           OR (step IS NULL AND recovery = ANY(recovery_hashes)))
        RETURNING 1
    ) SELECT EXISTS (SELECT FROM used)
$$;
REVOKE ALL ON FUNCTION public.fn_factor_seed(integer), public.fn_consume_factor(integer,bigint,text) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_factor_seed(integer), public.fn_consume_factor(integer,bigint,text) TO role_auth;

CREATE FUNCTION public.fn_inventory_audit()
RETURNS TABLE(changed_at timestamptz, actor text, database_login text, table_name text, operation text, record_id text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT l.changed_at, coalesce(a.username::text, 'Admin #' || l.actor_admin_id, l.database_login),
           l.database_login, l.table_name, l.operation, l.record_id
    FROM public.fn_get_admin_audit(50) l LEFT JOIN public.admin a ON a.admin_id = l.actor_admin_id
    ORDER BY l.audit_id DESC
$$;
REVOKE ALL ON FUNCTION public.fn_inventory_audit() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_inventory_audit() TO role_admin;
COMMIT;
