-- Run once as metalframe_maintenance after 007. Keep legacy rows unchanged.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

ALTER TABLE public.orders DROP CONSTRAINT shipped_with_tracking;
ALTER TABLE public.orders ADD CONSTRAINT shipped_with_numeric_tracking CHECK (
    (status <> 'Shipped' OR tracking_number IS NOT NULL)
    AND (tracking_number IS NULL OR tracking_number ~ '^[0-9]{3,50}$')
) NOT VALID;

CREATE OR REPLACE PROCEDURE public.sp_ship_order(oid integer, tracking text, correction boolean)
LANGUAGE plpgsql SECURITY DEFINER SET search_path=pg_catalog,public,pg_temp AS $$
BEGIN
    IF tracking IS NULL OR tracking !~ '^[0-9]{3,50}$' THEN
        RAISE EXCEPTION 'Tracking number must contain 3 to 50 digits only' USING ERRCODE='22023';
    END IF;
    UPDATE orders SET status='Shipped', tracking_number=tracking
    WHERE order_id=oid AND status=CASE WHEN correction THEN 'Shipped' ELSE 'Processing' END;
    IF NOT FOUND THEN RAISE EXCEPTION 'Refresh order status' USING ERRCODE='22023'; END IF;
END $$;
COMMIT;
