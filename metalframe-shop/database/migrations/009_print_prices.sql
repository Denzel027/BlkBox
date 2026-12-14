-- BLKBOX | Run the entire file on blkbox_db as metalframe_maintenance.
-- USD per print. Existing order items keep their original product IDs and prices.
BEGIN;
SET LOCAL ROLE metalframe_owner;
SET LOCAL lock_timeout = '5s';

INSERT INTO public.size_option (label)
SELECT v.label FROM (VALUES ('8x10'), ('12x18'), ('16x20'), ('16x24')) AS v(label)
WHERE NOT EXISTS (SELECT FROM public.size_option s WHERE s.label = v.label);

MERGE INTO public.product AS p
USING (
    SELECT f.frame_type_id, s.size_id,
           CASE f.name WHEN 'Regular' THEN v.regular ELSE v.premium END AS price
    FROM (VALUES ('8x10', 25, 40), ('12x18', 35, 80),
                 ('16x20', 100, 130), ('16x24', 120, 180)) AS v(label, regular, premium)
    JOIN public.size_option s ON s.label = v.label
    CROSS JOIN public.frame_type f
    WHERE f.name IN ('Regular', 'Premium')
) AS src
ON p.frame_type_id = src.frame_type_id AND p.size_id = src.size_id
WHEN MATCHED AND (p.price <> src.price OR NOT p.is_available) THEN
    UPDATE SET price = src.price, is_available = true
WHEN NOT MATCHED THEN
    INSERT (frame_type_id, size_id, price, is_available)
    VALUES (src.frame_type_id, src.size_id, src.price, true);

UPDATE public.product p SET is_available = false
FROM public.frame_type f, public.size_option s
WHERE p.frame_type_id = f.frame_type_id AND p.size_id = s.size_id
  AND f.name IN ('Regular', 'Premium') AND s.label IN ('5x7', '11x14')
  AND p.is_available;

DO $check$
BEGIN
    IF (SELECT count(*) FROM public.fn_get_catalog()
        WHERE frame_name IN ('Regular','Premium')
          AND size_label IN ('8x10','12x18','16x20','16x24')) <> 8
       OR EXISTS (SELECT FROM public.fn_get_catalog()
                  WHERE frame_name IN ('Regular','Premium') AND size_label IN ('5x7','11x14')) THEN
        RAISE EXCEPTION 'Catalog check failed. Confirm the Regular and Premium frame types and size labels.';
    END IF;
END $check$;

SELECT size_label, max(price) FILTER (WHERE frame_name='Regular') AS regular_usd,
       max(price) FILTER (WHERE frame_name='Premium') AS premium_usd
FROM public.fn_get_catalog() WHERE frame_name IN ('Regular','Premium')
GROUP BY size_label ORDER BY regular_usd;
COMMIT;
