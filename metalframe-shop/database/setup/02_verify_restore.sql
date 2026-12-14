-- Run after restoring the latest full database into an empty, locally owned database.
-- Use the provisioning connection for this one-time database access configuration.
BEGIN;
DO $$
BEGIN
    IF (SELECT datdba FROM pg_database WHERE datname = current_database()) <> 'metalframe_owner'::regrole
       OR to_regclass('public.orders') IS NULL
       OR NOT EXISTS (SELECT FROM pg_constraint WHERE conrelid=to_regclass('public.orders')
                      AND conname='shipped_with_numeric_tracking')
       OR to_regprocedure('public.fn_audit_history(text,integer)') IS NULL
       OR to_regprocedure('public.fn_my_orders(integer,integer,integer)') IS NULL
       OR to_regprocedure('public.fn_fulfillment(integer)') IS NULL
       OR to_regprocedure('public.sp_consume_factor(integer,bigint,text)') IS NULL THEN
        RAISE EXCEPTION 'Check the target database, owner and backup version. Expected a complete copy through 008.';
    END IF;
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM PUBLIC', current_database());
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO metalframe_maintenance, role_customer, role_admin, role_report, role_auth, role_worker', current_database());
END $$;
SET LOCAL ROLE metalframe_owner;
DO $$
BEGIN
    IF NOT (has_function_privilege('web_admin','public.fn_audit_history(text,integer)','EXECUTE')
        AND has_function_privilege('web_admin','public.fn_get_order_summary(integer)','EXECUTE')
        AND has_function_privilege('web_admin','public.fn_get_order_details(integer,integer)','EXECUTE')
        AND has_function_privilege('web_admin','public.fn_fulfillment(integer)','EXECUTE')
        AND has_function_privilege('web_customer','public.fn_my_orders(integer,integer,integer)','EXECUTE')
        AND has_function_privilege('web_worker','public.sp_purge_photos(integer,integer)','EXECUTE')
        AND has_function_privilege('web_auth','public.fn_login_identity(text)','EXECUTE')
        AND has_function_privilege('report_user','public.fn_sales_report(date,date)','EXECUTE'))
        OR has_function_privilege('web_customer','public.fn_audit_history(text,integer)','EXECUTE')
        OR has_table_privilege('web_admin','public.orders','SELECT,INSERT,UPDATE,DELETE') THEN
        RAISE EXCEPTION 'Unexpected permissions. Confirm role membership, ownership and access grants in the full restore.';
    END IF;
END $$;
COMMIT;

BEGIN READ ONLY;
SET LOCAL ROLE metalframe_owner;
SELECT current_database() AS restored_database, count(*) AS orders,
       count(*) FILTER (WHERE NOT payment_required) AS historical_orders,
       (SELECT count(*) FROM public.payment WHERE status='Paid') AS paid_orders,
       (SELECT count(*) FROM metalframe_private.admin_factor) AS enrolled_admins
FROM public.orders;
COMMIT;
