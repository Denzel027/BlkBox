-- Run once as metalframe_maintenance after 004. Existing orders keep their original totals.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

ALTER TABLE public.orders ADD COLUMN payment_required boolean NOT NULL DEFAULT false;
ALTER TABLE public.orders ALTER COLUMN payment_required SET DEFAULT true;

CREATE TABLE public.payment (
    payment_id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    order_id integer NOT NULL REFERENCES public.orders(order_id),
    provider text NOT NULL DEFAULT 'paypal_sandbox' CHECK (provider = 'paypal_sandbox'),
    paypal_order_id text UNIQUE,
    capture_id text UNIQUE,
    amount numeric(12,2) NOT NULL CHECK (amount > 0),
    currency text NOT NULL DEFAULT 'USD' CHECK (currency = 'USD'),
    status text NOT NULL DEFAULT 'Created' CHECK (status IN
        ('Created','Awaiting approval','Verifying','Paid','Failed','Cancelled')),
    created_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    paid_at timestamptz,
    CHECK ((status = 'Paid') = (paid_at IS NOT NULL)),
    CHECK ((status = 'Paid') = (capture_id IS NOT NULL)),
    CHECK (status IN ('Created','Failed','Cancelled') OR paypal_order_id IS NOT NULL)
);
-- A settled or uncertain attempt blocks every other charge on this order.
CREATE UNIQUE INDEX uq_current_payment ON public.payment(order_id)
    WHERE status NOT IN ('Failed','Cancelled');
CREATE INDEX ix_payment_history ON public.payment(order_id, created_at DESC);
REVOKE ALL ON public.payment FROM PUBLIC, role_customer, role_admin, role_auth, role_worker, role_report;

CREATE TRIGGER trg_audit_payment AFTER INSERT OR UPDATE OR DELETE ON public.payment
FOR EACH ROW EXECUTE FUNCTION public.trg_fn_audit('payment_id');

CREATE FUNCTION metalframe_private.guard_payment() RETURNS trigger
LANGUAGE plpgsql SET search_path = pg_catalog, public, pg_temp AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NOT NEW.payment_required OR NEW.status <> 'Pending' THEN
            RAISE EXCEPTION 'New orders require payment and must start pending' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF NEW.payment_required IS DISTINCT FROM OLD.payment_required THEN
        RAISE EXCEPTION 'Payment policy is fixed at checkout' USING ERRCODE = '23514';
    END IF;
    IF NOT NEW.payment_required THEN RETURN NEW; END IF;
    IF NEW.status IN ('Processing','Shipped','Delivered') AND NOT EXISTS (
        SELECT FROM payment WHERE order_id=NEW.order_id AND status='Paid' AND amount=NEW.total
    ) THEN
        RAISE EXCEPTION 'Confirmed payment required before production';
    END IF;
    IF (NEW.total IS DISTINCT FROM OLD.total OR NEW.status='Cancelled') AND EXISTS (
        SELECT FROM payment WHERE order_id=NEW.order_id AND status NOT IN ('Failed','Cancelled')
    ) THEN
        RAISE EXCEPTION 'Resolve the payment first' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER trg_payment_guard BEFORE INSERT OR UPDATE OF payment_required,status,total ON public.orders
FOR EACH ROW EXECUTE FUNCTION metalframe_private.guard_payment();

CREATE FUNCTION public.fn_checkout_payment(cid integer, oid integer DEFAULT NULL)
RETURNS TABLE(order_id integer, total numeric, payment_status text, payment_id uuid, paypal_order_id text,
              capture_id text, shipping_street varchar, shipping_city varchar, shipping_postal_code varchar)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
    SELECT o.order_id, o.total, coalesce(p.status,'Unpaid'), p.payment_id, p.paypal_order_id, p.capture_id,
           o.shipping_street, o.shipping_city, o.shipping_postal_code
    FROM orders o LEFT JOIN LATERAL (
        SELECT * FROM payment a WHERE a.order_id=o.order_id ORDER BY a.created_at DESC LIMIT 1
    ) p ON true
    WHERE o.customer_id=metalframe_private.customer_id(cid) AND o.payment_required
      AND o.status <> 'Cancelled'
      AND (o.order_id=oid OR (oid IS NULL AND o.status='Pending' AND p.status IS DISTINCT FROM 'Paid'))
    ORDER BY o.order_date DESC,o.order_id DESC
$$;

CREATE FUNCTION public.fn_admin_payment(oid integer)
RETURNS TABLE(payment_status text, capture_id text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
    SELECT CASE WHEN o.payment_required THEN coalesce(p.status,'Unpaid') ELSE 'Historical' END, p.capture_id
    FROM orders o LEFT JOIN LATERAL (
        SELECT * FROM payment a WHERE a.order_id=o.order_id ORDER BY a.created_at DESC LIMIT 1
    ) p ON true WHERE o.order_id=oid
$$;

-- Only the server-side authentication connection can record provider results.
CREATE PROCEDURE public.sp_start_payment(cid integer, oid integer, OUT attempt uuid)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
DECLARE
    due numeric;
BEGIN
    PERFORM metalframe_private.customer_id(cid);
    SELECT total INTO due FROM orders
    WHERE order_id=oid AND customer_id=cid AND payment_required AND status='Pending' FOR UPDATE;
    IF NOT FOUND OR due <= 0 THEN
        RAISE EXCEPTION 'Order is not payable' USING ERRCODE = '22023';
    END IF;
    SELECT payment_id INTO attempt FROM payment WHERE order_id=oid AND status NOT IN ('Failed','Cancelled');
    IF NOT FOUND THEN
        INSERT INTO payment(order_id,amount) VALUES (oid,due) RETURNING payment_id INTO attempt;
    END IF;
END $$;

CREATE PROCEDURE public.sp_record_payment(cid integer, oid integer, attempt uuid, new_status text,
    remote_id text, receipt text, verified_amount numeric, verified_currency text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = pg_catalog, public, pg_temp AS $$
DECLARE
    p payment;
    due numeric;
BEGIN
    PERFORM metalframe_private.customer_id(cid);
    SELECT total INTO STRICT due FROM orders
    WHERE order_id=oid AND customer_id=cid AND payment_required AND status='Pending' FOR UPDATE;
    SELECT * INTO STRICT p FROM payment WHERE payment_id=attempt AND order_id=oid FOR UPDATE;
    IF p.amount <> due OR (p.paypal_order_id IS NOT NULL AND p.paypal_order_id IS DISTINCT FROM remote_id) THEN
        RAISE EXCEPTION 'Payment does not match order' USING ERRCODE = '22023';
    END IF;
    IF new_status='Paid' AND (verified_amount IS DISTINCT FROM due OR verified_currency IS DISTINCT FROM p.currency
       OR nullif(receipt,'') IS NULL OR (p.capture_id IS NOT NULL AND p.capture_id <> receipt)) THEN
        RAISE EXCEPTION 'Invalid capture' USING ERRCODE = '22023';
    END IF;
    IF p.status=new_status THEN RETURN; END IF;
    IF (p.status,new_status) NOT IN (
        ('Created','Awaiting approval'),('Created','Failed'),('Created','Cancelled'),
        ('Awaiting approval','Cancelled'),('Awaiting approval','Failed'),('Awaiting approval','Verifying'),
        ('Verifying','Paid'),('Verifying','Failed')
    ) THEN
        RAISE EXCEPTION 'Invalid payment transition' USING ERRCODE = '22023';
    END IF;
    UPDATE payment SET status=new_status, paypal_order_id=remote_id,
        capture_id=CASE WHEN new_status='Paid' THEN receipt END,
        paid_at=CASE WHEN new_status='Paid' THEN clock_timestamp() END
    WHERE payment_id=attempt;
END $$;

REVOKE ALL ON FUNCTION public.fn_checkout_payment(integer,integer), public.fn_admin_payment(integer) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_checkout_payment(integer,integer) TO role_customer;
GRANT EXECUTE ON FUNCTION public.fn_admin_payment(integer) TO role_admin;
REVOKE ALL ON PROCEDURE public.sp_start_payment(integer,integer),
    public.sp_record_payment(integer,integer,uuid,text,text,text,numeric,text) FROM PUBLIC;
GRANT EXECUTE ON PROCEDURE public.sp_start_payment(integer,integer),
    public.sp_record_payment(integer,integer,uuid,text,text,text,numeric,text) TO role_auth;
COMMIT;
