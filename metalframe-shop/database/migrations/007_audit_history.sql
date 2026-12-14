-- Apply once as metalframe_maintenance after 006. This leaves recorded events intact.
BEGIN;
SET LOCAL ROLE metalframe_owner;

-- Only project display fields. Raw snapshots can contain addresses and account details.
CREATE FUNCTION public.fn_audit_history(search_term text, skip_rows integer)
RETURNS TABLE(changed_at timestamptz, actor text, database_login text, table_name text,
              operation text, record_id text, order_ref text, change_text text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = pg_catalog, pg_temp AS $$
    WITH events AS (
        SELECT l.audit_id, l.changed_at,
               coalesce(a.username::text, 'Admin #' || l.actor_admin_id, l.changed_by) AS actor,
               l.changed_by, l.table_name, l.operation, l.record_id,
               CASE WHEN l.table_name = 'orders' THEN l.record_id
                    WHEN l.table_name = 'payment' THEN coalesce(l.new_data,l.old_data)->>'order_id'
               END AS order_ref, l.old_data AS prev, l.new_data AS curr
        FROM public.audit_log l LEFT JOIN public.admin a ON a.admin_id = l.actor_admin_id
    )
    SELECT e.changed_at, e.actor, e.changed_by, e.table_name, e.operation, e.record_id, e.order_ref,
        coalesce(nullif(concat_ws(' · ',
            CASE WHEN e.table_name IN ('orders','payment','support_ticket')
                   AND e.curr->>'status' IS DISTINCT FROM e.prev->>'status'
                 THEN concat_ws(' → ',e.prev->>'status',e.curr->>'status') END,
            CASE WHEN e.table_name='orders' AND e.prev->>'tracking_number' IS DISTINCT FROM e.curr->>'tracking_number'
                 THEN 'Tracking ' || concat_ws(' → ',e.prev->>'tracking_number',e.curr->>'tracking_number') END,
            CASE WHEN e.table_name='product' AND e.prev->>'price' IS DISTINCT FROM e.curr->>'price'
                 THEN 'Price ' || concat_ws(' → ', '$' || (e.prev->>'price'), '$' || (e.curr->>'price')) END,
            CASE WHEN e.table_name='product' AND e.prev->>'is_available' IS DISTINCT FROM e.curr->>'is_available'
                 THEN concat_ws(' → ',
                    CASE e.prev->>'is_available' WHEN 'true' THEN 'Available' WHEN 'false' THEN 'Unavailable' END,
                    CASE e.curr->>'is_available' WHEN 'true' THEN 'Available' WHEN 'false' THEN 'Unavailable' END) END,
            CASE WHEN e.table_name='frame_type' THEN concat_ws(' → ',e.prev->>'name',e.curr->>'name')
                 WHEN e.table_name='size_option' THEN concat_ws(' → ',e.prev->>'label',e.curr->>'label') END,
            CASE WHEN e.operation='UPDATE' AND e.table_name IN ('admin','customer')
                   AND e.prev->>'email' IS DISTINCT FROM e.curr->>'email' THEN 'Email changed' END,
            CASE WHEN e.operation='UPDATE' AND e.table_name='admin'
                   AND e.prev->>'username' IS DISTINCT FROM e.curr->>'username' THEN 'Username changed' END
        ),''), CASE e.operation WHEN 'INSERT' THEN 'Record created' WHEN 'DELETE' THEN 'Record removed'
              ELSE 'Record updated' END)
    FROM events e
    WHERE coalesce(search_term,'')='' OR
          CASE WHEN search_term ~ '^#?[0-9]+$' THEN e.order_ref=ltrim(search_term,'#') OR
               (left(search_term,1)<>'#' AND e.record_id=search_term)
          ELSE strpos(lower(concat_ws(' ',e.actor,e.changed_by,e.table_name,e.operation,e.record_id)),
                      lower(search_term)) > 0 END
    ORDER BY e.audit_id DESC LIMIT 16 OFFSET greatest(0,skip_rows)
$$;
REVOKE ALL ON FUNCTION public.fn_audit_history(text,integer) FROM PUBLIC;
GRANT EXECUTE ON FUNCTION public.fn_audit_history(text,integer) TO role_admin;
COMMIT;
