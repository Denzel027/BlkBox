-- Run once as metalframe_maintenance after migration 005.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

-- A JSON array checks out the whole cart. A single saved row checks out only that print.
CREATE OR REPLACE PROCEDURE public.sp_submit_checkout(
    cid integer, street_line text, city_name text, postal text, request_id uuid,
    expected jsonb, OUT placed_id integer
)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
DECLARE
    destination integer;
    single_item boolean := jsonb_typeof(expected) = 'object';
    selected integer := (expected ->> 'cart_item_id')::integer;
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
    WHERE c.customer_id = cid AND (NOT single_item OR c.cart_item_id=selected)
    ORDER BY p.product_id FOR SHARE OF p;
    IF single_item THEN
        expected := jsonb_build_array(expected);
    END IF;
    IF expected IS DISTINCT FROM (SELECT jsonb_agg(to_jsonb(item) ORDER BY cart_item_id)
                                  FROM fn_get_cart(cid) item WHERE NOT single_item OR cart_item_id=selected) OR expected IS NULL THEN
        RAISE EXCEPTION 'Cart changed' USING ERRCODE = '40001';
    END IF;
    SELECT address_id INTO destination FROM address
    WHERE customer_id = cid AND street = street_line AND city = city_name AND postal_code = postal
    ORDER BY address_id LIMIT 1;
    IF NOT FOUND THEN
        CALL sp_add_address(cid, street_line, city_name, postal, false, destination);
    END IF;
    IF NOT single_item THEN
        CALL sp_checkout(cid, destination, request_id, placed_id);
        RETURN;
    END IF;
    INSERT INTO orders(customer_id,address_id,checkout_request_id)
        VALUES(cid,destination,request_id) RETURNING order_id INTO placed_id;
    INSERT INTO order_item(order_id,photo_id,product_id,quantity)
        SELECT placed_id,photo_id,product_id,quantity FROM cart_item
        WHERE customer_id=cid AND cart_item_id=selected;
    IF NOT FOUND THEN RAISE EXCEPTION 'Print changed' USING ERRCODE='40001'; END IF;
    DELETE FROM cart_item WHERE customer_id=cid AND cart_item_id=selected;
END $$;

ALTER TABLE public.orders ADD COLUMN tracking_number varchar(50);
-- Grandfather already shipped demo records. New transitions require a waybill.
ALTER TABLE public.orders ADD CONSTRAINT shipped_with_tracking CHECK (
    (status <> 'Shipped' OR tracking_number IS NOT NULL)
    AND (tracking_number IS NULL OR tracking_number ~ '^[A-Za-z0-9][A-Za-z0-9-]{2,49}$')
) NOT VALID;

CREATE PROCEDURE public.sp_ship_order(oid integer, tracking text, correction boolean)
LANGUAGE plpgsql SECURITY DEFINER SET search_path=pg_catalog,public,pg_temp AS $$
BEGIN
    IF coalesce(btrim(tracking),'') !~ '^[A-Za-z0-9][A-Za-z0-9-]{2,49}$' THEN
        RAISE EXCEPTION 'Invalid tracking number' USING ERRCODE='22023';
    END IF;
    UPDATE orders SET status='Shipped', tracking_number=btrim(tracking)
    WHERE order_id=oid AND status=CASE WHEN correction THEN 'Shipped' ELSE 'Processing' END;
    IF NOT FOUND THEN RAISE EXCEPTION 'Refresh order status' USING ERRCODE='22023'; END IF;
END $$;
CREATE TRIGGER trg_audit_tracking AFTER UPDATE OF tracking_number ON public.orders
FOR EACH ROW WHEN (OLD.status=NEW.status AND OLD.tracking_number IS DISTINCT FROM NEW.tracking_number)
EXECUTE FUNCTION public.trg_fn_audit('order_id');

CREATE FUNCTION public.fn_my_orders(cid integer, oid integer, skip_rows integer)
RETURNS TABLE(order_id integer, order_date timestamptz, status varchar, total numeric,
    payment_status text, paid_at timestamptz, capture_id text, tracking_number varchar,
    street varchar, city varchar, postal_code varchar, reviewed boolean)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path=pg_catalog,public,pg_temp AS $$
    SELECT o.order_id,o.order_date,o.status,o.total,
           CASE WHEN o.payment_required THEN coalesce(p.status,'Unpaid') ELSE 'Historical' END,
           p.paid_at,p.capture_id,o.tracking_number,o.shipping_street,o.shipping_city,o.shipping_postal_code,
           r.order_id IS NOT NULL
    FROM orders o
    LEFT JOIN LATERAL (SELECT a.* FROM payment a WHERE a.order_id=o.order_id
                       ORDER BY a.created_at DESC LIMIT 1) p ON true
    LEFT JOIN review r ON r.order_id=o.order_id
    WHERE o.customer_id=metalframe_private.customer_id(cid) AND (oid IS NULL OR o.order_id=oid)
    ORDER BY o.order_date DESC,o.order_id DESC
    LIMIT 9 OFFSET greatest(0,skip_rows)
$$;

CREATE FUNCTION public.fn_fulfillment(oid integer)
RETURNS TABLE(payment_status text, capture_id text, tracking_number varchar, address text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path=pg_catalog,public,pg_temp AS $$
    SELECT p.payment_status,p.capture_id,o.tracking_number,
           concat_ws(', ',o.shipping_street,o.shipping_city,o.shipping_postal_code)
    FROM orders o CROSS JOIN fn_admin_payment(oid) p WHERE o.order_id=oid
$$;
REVOKE ALL ON FUNCTION public.fn_my_orders(integer,integer,integer),public.fn_fulfillment(integer) FROM PUBLIC;
REVOKE ALL ON PROCEDURE public.sp_ship_order(integer,text,boolean) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_my_orders(integer,integer,integer) TO role_customer;
GRANT EXECUTE ON FUNCTION public.fn_fulfillment(integer) TO role_admin;
GRANT EXECUTE ON PROCEDURE public.sp_ship_order(integer,text,boolean) TO role_admin;
COMMIT;
