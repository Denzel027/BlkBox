-- Run on blkbox_db as metalframe_maintenance after restoring the December 14 archive.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

-- The gallery is shared. Only the review text and local posting date are public.
CREATE OR REPLACE FUNCTION public.fn_recent_reviews()
RETURNS TABLE(body text, posted_on date)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    SELECT r.body, (r.created_at AT TIME ZONE 'Asia/Manila')::date
    FROM public.review r
    ORDER BY r.created_at DESC, r.order_id DESC
$$;

REVOKE ALL ON FUNCTION public.fn_recent_reviews() FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_recent_reviews() TO role_customer;
COMMIT;
