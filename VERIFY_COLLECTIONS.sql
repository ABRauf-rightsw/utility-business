-- Read-only reconciliation for utility_businesses in Laragon / phpMyAdmin.
-- Keep practice rows separate. An unclassified invoice does not imply debt.
SELECT tenant_id,is_sample,COUNT(*) AS invoices,
       COUNT(CASE WHEN balance_minor IS NULL THEN 1 END) AS unclassified,
       COUNT(CASE WHEN balance_minor=0 THEN 1 END) AS paid,
       COUNT(CASE WHEN balance_minor>0 THEN 1 END) AS open_invoices,
       CAST(SUM(COALESCE(balance_minor,0))/100 AS DECIMAL(38,2)) AS outstanding_pkr
FROM invoices GROUP BY tenant_id,is_sample ORDER BY tenant_id,is_sample;

-- Each exception query below should return an empty result.
SELECT i.tenant_id,i.id,i.number,i.total_minor,i.balance_minor,COALESCE(SUM(p.amount_minor),0) AS receipts
FROM invoices i LEFT JOIN invoice_payments p ON i.tenant_id=p.tenant_id AND i.id=p.invoice_id AND p.reversed_at IS NULL
GROUP BY i.tenant_id,i.id,i.number,i.total_minor,i.balance_minor,i.due_on,i.issued_on
HAVING (i.balance_minor IS NULL AND (COUNT(p.id)>0 OR i.due_on IS NOT NULL))
    OR (i.balance_minor IS NOT NULL AND i.balance_minor+receipts<>i.total_minor)
    OR (i.balance_minor=0 AND i.due_on IS NOT NULL)
    OR (i.balance_minor>0 AND (i.due_on IS NULL OR i.due_on<i.issued_on));

SELECT p.tenant_id,p.invoice_id,p.id FROM invoice_payments p
LEFT JOIN invoices i ON p.tenant_id=i.tenant_id AND p.invoice_id=i.id
WHERE i.id IS NULL OR p.amount_minor=0 OR p.received_on<i.issued_on
   OR p.method NOT IN ('cash','bank','card','easypaisa','jazzcash');

SELECT i.tenant_id,i.number FROM invoices i
LEFT JOIN invoice_items l ON l.tenant_id=i.tenant_id AND l.invoice_id=i.id
GROUP BY i.tenant_id,i.id,i.number,i.total_minor
HAVING COUNT(l.id)=0 OR SUM(l.total_minor)<>i.total_minor;
