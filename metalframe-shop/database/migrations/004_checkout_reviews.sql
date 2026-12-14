-- Apply once after migrations 001-003 as metalframe_maintenance.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

CREATE PROCEDURE public.sp_login_attempt(p_key text, p_limit integer, OUT allowed boolean)
LANGUAGE plpgsql SECURITY DEFINER SET search_path TO pg_catalog, public, pg_temp AS $$
DECLARE
    entry login_throttle;
BEGIN
    INSERT INTO login_throttle (throttle_key) VALUES (p_key) ON CONFLICT DO NOTHING;
    SELECT * INTO entry FROM login_throttle WHERE throttle_key = p_key FOR UPDATE;
    IF entry.locked_until > now() THEN
        allowed := false;
        RETURN;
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
    allowed := true;
END $$;

CREATE PROCEDURE public.sp_login_success(p_account text, p_source text)
LANGUAGE sql SECURITY DEFINER SET search_path TO pg_catalog, public, pg_temp AS $$
    DELETE FROM login_throttle WHERE throttle_key = p_account;
    UPDATE login_throttle SET attempts = greatest(attempts - 1, 0), locked_until = NULL WHERE throttle_key = p_source;
$$;

CREATE PROCEDURE public.sp_purge_photos(p_grace_seconds integer, p_limit integer, OUT removed integer)
LANGUAGE plpgsql SECURITY DEFINER SET search_path TO pg_catalog, public, pg_temp AS $$
DECLARE
    candidate record;
BEGIN
    removed := 0;
    IF p_grace_seconds IS NULL OR p_grace_seconds < 0 OR p_limit IS NULL OR p_limit NOT BETWEEN 1 AND 500 THEN
        RAISE EXCEPTION 'Invalid photo cleanup settings' USING ERRCODE = '22023';
    END IF;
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
END $$;

CREATE PROCEDURE public.sp_complete_photo_file(p_queue_id integer)
LANGUAGE sql SECURITY DEFINER SET search_path TO pg_catalog, public, pg_temp AS $$
    UPDATE photo_delete_queue SET completed_at = now() WHERE queue_id = p_queue_id;
$$;


CREATE PROCEDURE public.sp_enroll_factor(id integer, seed text, step bigint, codes text[])
LANGUAGE sql SET search_path = pg_catalog, pg_temp AS $$
    INSERT INTO metalframe_private.admin_factor(admin_id, encrypted_seed, last_step, recovery_hashes)
    VALUES (id, seed, step, codes);
$$;

CREATE PROCEDURE public.sp_consume_factor(id integer, step bigint, recovery text, OUT accepted boolean)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
BEGIN
    UPDATE metalframe_private.admin_factor
    SET last_step = coalesce(step, last_step),
        recovery_hashes = array_remove(recovery_hashes, recovery)
    WHERE admin_id = id AND
      ((recovery IS NULL AND step > last_step AND
        abs(step - floor(extract(epoch FROM clock_timestamp()) / 30)) <= 1)
       OR (step IS NULL AND recovery = ANY(recovery_hashes)));
    accepted := FOUND;
END $$;

-- Compare the exact cart the customer saw with locked, current rows.
CREATE PROCEDURE public.sp_submit_checkout(
    cid integer, street_line text, city_name text, postal text, request_id uuid,
    expected jsonb, OUT placed_id integer
)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
DECLARE
    destination integer;
BEGIN
    PERFORM metalframe_private.customer_id(cid);
    PERFORM pg_advisory_xact_lock(57103, cid);
    SELECT order_id INTO placed_id FROM orders
    WHERE customer_id = cid AND checkout_request_id = request_id;
    IF FOUND THEN RETURN; END IF;

    IF coalesce(btrim(street_line),'') = '' OR length(street_line) > 150
       OR coalesce(btrim(city_name),'') = '' OR length(city_name) > 80
       OR coalesce(btrim(postal),'') = '' OR length(postal) > 10 THEN
        RAISE EXCEPTION 'Invalid shipping address' USING ERRCODE = '22023';
    END IF;
    PERFORM p.product_id FROM product p JOIN cart_item c USING (product_id)
    WHERE c.customer_id = cid ORDER BY p.product_id FOR SHARE OF p;
    IF expected IS DISTINCT FROM (SELECT jsonb_agg(to_jsonb(item) ORDER BY cart_item_id)
                                  FROM fn_get_cart(cid) item) OR expected IS NULL THEN
        RAISE EXCEPTION 'Cart changed' USING ERRCODE = '40001';
    END IF;
    SELECT address_id INTO destination FROM address
    WHERE customer_id = cid AND street = street_line AND city = city_name AND postal_code = postal
    ORDER BY address_id LIMIT 1;
    IF NOT FOUND THEN
        CALL sp_add_address(cid, street_line, city_name, postal, false, destination);
    END IF;
    CALL sp_checkout(cid, destination, request_id, placed_id);
END $$;

CREATE TABLE public.review (
    order_id integer PRIMARY KEY REFERENCES public.orders(order_id),
    body text NOT NULL CHECK (length(btrim(body)) BETWEEN 10 AND 1000),
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX ix_review_recent ON public.review(created_at DESC, order_id DESC);
CREATE INDEX ix_orders_recent ON public.orders(order_date DESC, order_id DESC);

-- Plan for each combination of optional filters. An exact #ID uses the primary key.
CREATE OR REPLACE FUNCTION public.fn_admin_find_orders(text, text, integer, integer)
RETURNS TABLE(order_id integer, customer_id integer, order_date timestamptz, status varchar, total numeric)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp
SET plan_cache_mode = force_custom_plan AS $$
BEGIN
    RETURN QUERY SELECT o.order_id, o.customer_id, o.order_date, o.status, o.total
    FROM public.orders o
    WHERE ($1 IS NULL OR o.status = $1)
      AND ($2 IS NULL OR CASE
          WHEN $2 ~ '^#[0-9]{1,10}$' THEN o.order_id = substring($2 FROM 2)::bigint
          WHEN $2 ~ '^[0-9]{1,10}$' THEN o.order_id = $2::bigint OR o.customer_id = $2::bigint
          ELSE o.customer_id IN (SELECT c.customer_id FROM public.customer c
              WHERE strpos(lower(c.fname || ' ' || c.lname), lower($2)) > 0)
          END)
    ORDER BY o.order_date DESC, o.order_id DESC
    LIMIT greatest(1, least($3, 5000)) OFFSET greatest(0, $4);
END $$;

CREATE FUNCTION public.fn_reviewable_orders(cid integer)
RETURNS TABLE(order_id integer, delivered_on date)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
    SELECT o.order_id, (o.delivered_at AT TIME ZONE 'Asia/Manila')::date
    FROM orders o LEFT JOIN review r USING(order_id)
    WHERE o.customer_id = metalframe_private.customer_id(cid)
      AND o.status = 'Delivered' AND r.order_id IS NULL
    ORDER BY o.delivered_at DESC, o.order_id DESC
$$;

CREATE PROCEDURE public.sp_submit_review(cid integer, oid integer, content text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
BEGIN
    PERFORM metalframe_private.customer_id(cid);
    IF NOT EXISTS (SELECT FROM orders WHERE order_id = oid AND customer_id = cid AND status = 'Delivered') THEN
        RAISE EXCEPTION 'No eligible order' USING ERRCODE = '22023';
    END IF;
    INSERT INTO review(order_id, body) VALUES (oid, btrim(content));
END $$;

CREATE FUNCTION public.fn_recent_reviews()
RETURNS TABLE(body text, posted_on date)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
    SELECT r.body, (r.created_at AT TIME ZONE 'Asia/Manila')::date
    FROM review r ORDER BY created_at DESC, order_id DESC LIMIT 12
$$;

REVOKE ALL ON TABLE public.review FROM PUBLIC, role_customer, role_auth, role_admin, role_report, role_worker;
REVOKE ALL ON PROCEDURE public.sp_enroll_factor(integer,text,bigint,text[]) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_login_attempt(text,integer), public.sp_login_success(text,text), public.sp_consume_factor(integer,bigint,text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_login_attempt(text,integer), public.sp_login_success(text,text), public.sp_consume_factor(integer,bigint,text) TO role_auth;
REVOKE ALL ON PROCEDURE public.sp_purge_photos(integer,integer), public.sp_complete_photo_file(integer) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_purge_photos(integer,integer), public.sp_complete_photo_file(integer) TO role_worker;
REVOKE ALL ON PROCEDURE public.sp_submit_checkout(integer,text,text,text,uuid,jsonb), public.sp_submit_review(integer,integer,text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_submit_checkout(integer,text,text,text,uuid,jsonb), public.sp_submit_review(integer,integer,text) TO role_customer;
REVOKE ALL ON FUNCTION public.fn_reviewable_orders(integer), public.fn_recent_reviews() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_reviewable_orders(integer), public.fn_recent_reviews() TO role_customer;

-- Retire the previous write entry points. Existing data and MFA keys stay in place.
DROP FUNCTION public.fn_login_attempt(text,integer), public.fn_login_success(text,text),
    public.fn_consume_factor(integer,bigint,text), public.fn_purge_photos(integer,integer),
    public.fn_complete_photo_file(integer);
COMMIT;
