BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

CREATE OR REPLACE FUNCTION public.fn_recent_reviews()
RETURNS TABLE(body text, posted_on date)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT r.body, (r.created_at AT TIME ZONE 'America/Los_Angeles')::date
    FROM public.review r
    ORDER BY r.created_at DESC, r.order_id DESC
$$;

REVOKE ALL ON FUNCTION public.fn_recent_reviews() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_recent_reviews() TO role_customer;

CREATE OR REPLACE FUNCTION public.fn_reviewable_orders(cid integer) RETURNS TABLE(order_id integer, delivered_on date)
    LANGUAGE sql STABLE SECURITY DEFINER
    SET search_path TO 'pg_catalog', 'public', 'pg_temp'
    AS $$
    SELECT o.order_id, (o.delivered_at AT TIME ZONE 'America/Los_Angeles')::date
    FROM public.orders o LEFT JOIN public.review r USING(order_id)
    WHERE o.customer_id = metalframe_private.customer_id(cid)
      AND o.status = 'Delivered' AND r.order_id IS NULL
    ORDER BY o.delivered_at DESC, o.order_id DESC
$$;

CREATE OR REPLACE FUNCTION public.fn_sales_report(p_from date, p_to date) RETURNS TABLE(sale_date date, orders_count bigint, revenue numeric)
    LANGUAGE sql STABLE SECURITY DEFINER
    SET search_path = pg_catalog, pg_temp
    AS $$
    SELECT (o.delivered_at AT TIME ZONE 'America/Los_Angeles')::date, count(*), sum(o.total)
    FROM public.orders o
    WHERE o.status = 'Delivered'
      AND o.delivered_at >= p_from::timestamp AT TIME ZONE 'America/Los_Angeles'
      AND o.delivered_at < (p_to + 1)::timestamp AT TIME ZONE 'America/Los_Angeles'
    GROUP BY (o.delivered_at AT TIME ZONE 'America/Los_Angeles')::date
    ORDER BY 1;
$$;

CREATE OR REPLACE FUNCTION public.fn_top_products(p_limit integer DEFAULT 10, p_from date DEFAULT NULL::date, p_to date DEFAULT NULL::date) RETURNS TABLE(product_id integer, frame_name character varying, size_label character varying, units_sold bigint, revenue numeric)
    LANGUAGE sql STABLE SECURITY DEFINER
    SET search_path = pg_catalog, pg_temp
    AS $$
    SELECT p.product_id, f.name, s.label, sum(oi.quantity)::bigint, sum(oi.quantity * oi.unit_price)
    FROM public.order_item oi
    JOIN public.orders o      ON o.order_id = oi.order_id
    JOIN public.product p     ON p.product_id = oi.product_id
    JOIN public.frame_type f  ON f.frame_type_id = p.frame_type_id
    JOIN public.size_option s ON s.size_id = p.size_id
    WHERE o.status = 'Delivered'
      AND (p_from IS NULL OR o.delivered_at >= p_from::timestamp AT TIME ZONE 'America/Los_Angeles')
      AND (p_to   IS NULL OR o.delivered_at < (p_to + 1)::timestamp AT TIME ZONE 'America/Los_Angeles')
    GROUP BY p.product_id, f.name, s.label
    ORDER BY sum(oi.quantity) DESC, p.product_id
    LIMIT p_limit;
$$;

ALTER FUNCTION public.fn_search_orders(text,date,date,integer,integer,integer) SET timezone = 'America/Los_Angeles';
COMMIT;
