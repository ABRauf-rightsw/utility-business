-- Run read-only in the utility_businesses database.
-- Summary per business. An empty balance means the owner has not counted this item.
SELECT tenant_id, COUNT(*) AS products,
       COUNT(stock_milli) AS tracked,
       COUNT(*) - COUNT(stock_milli) AS untracked,
       COUNT(CASE WHEN stock_milli = 0 THEN 1 END) AS sold_out,
       COUNT(CASE WHEN stock_milli > 0 AND stock_milli <= reorder_milli THEN 1 END) AS low_items
FROM products WHERE deleted_at IS NULL GROUP BY tenant_id ORDER BY tenant_id;

-- These exception checks should return zero rows, including historical products.
SELECT p.tenant_id,p.id,p.stock_milli,SUM(m.delta_milli) AS net_movements
FROM products p LEFT JOIN stock_movements m ON m.product_id=p.id AND m.tenant_id=p.tenant_id
WHERE p.stock_milli IS NOT NULL
GROUP BY p.tenant_id,p.id,p.stock_milli
HAVING COUNT(m.id)=0 OR SUM(m.delta_milli)<>p.stock_milli;

WITH balances AS (
 SELECT tenant_id,product_id,id,balance_milli,
        SUM(delta_milli) OVER (PARTITION BY tenant_id,product_id ORDER BY id ROWS UNBOUNDED PRECEDING) AS expected
 FROM stock_movements
)
SELECT * FROM balances WHERE balance_milli<>expected;

SELECT r.tenant_id,r.id
FROM stock_receipts r LEFT JOIN stock_movements m ON m.receipt_id=r.id AND m.tenant_id=r.tenant_id
GROUP BY r.tenant_id,r.id
HAVING COUNT(m.id)=0 OR COUNT(m.id)<>COUNT(DISTINCT m.product_id)
    OR MIN(m.delta_milli)<=0 OR COUNT(m.invoice_id)>0 OR SUM(m.reason<>'delivery')>0;
