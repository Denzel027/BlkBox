BEGIN;
SET LOCAL ROLE metalframe_owner;

CREATE OR REPLACE FUNCTION public.fn_orders_by_status()
RETURNS TABLE(status varchar, orders_count bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT o.status, count(*) FROM public.orders o GROUP BY o.status
$$;

CREATE OR REPLACE FUNCTION public.fn_admin_find_orders(text, text, integer, integer)
RETURNS TABLE(order_id integer, customer_id integer, order_date timestamptz, status varchar, total numeric)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT o.order_id, o.customer_id, o.order_date, o.status, o.total
    FROM public.orders o
    WHERE ($1 IS NULL OR o.status = $1)
      AND ($2 IS NULL OR o.order_id::text = ltrim($2, '#') OR o.customer_id::text = $2
           OR EXISTS (SELECT FROM public.customer c WHERE c.customer_id = o.customer_id
                      AND strpos(lower(c.fname || ' ' || c.lname), lower($2)) > 0))
    ORDER BY o.order_date DESC, o.order_id DESC
    LIMIT greatest(1, least($3, 5000)) OFFSET greatest(0, $4)
$$;

REVOKE ALL ON FUNCTION public.fn_orders_by_status(), public.fn_admin_find_orders(text,text,integer,integer) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_orders_by_status(), public.fn_admin_find_orders(text,text,integer,integer) TO role_admin;
GRANT EXECUTE ON FUNCTION public.fn_get_catalog(integer,integer,numeric,numeric,boolean),
    public.fn_get_frame_types(), public.fn_get_size_options(), public.fn_sales_report(date,date),
    public.fn_get_order_details(integer,integer) TO role_admin;
COMMIT;
