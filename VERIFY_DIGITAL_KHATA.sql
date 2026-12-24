-- Read-only consistency checks for MySQL 8. Select the application schema in phpMyAdmin.
-- First result is a count. All later results must be empty. Never repair by writing the totals here.
SELECT COUNT(*) AS accounts,COALESCE(SUM(balance),0) AS signed_paisa FROM ledger_accounts;

SELECT a.tenant_id,a.id FROM ledger_accounts a
LEFT JOIN ledger_entries e ON (e.tenant_id,e.account_id)=(a.tenant_id,a.id)
GROUP BY a.tenant_id,a.id,a.balance,a.last_on
HAVING a.balance<>COALESCE(SUM(e.delta),0) OR a.balance<>COALESCE(SUM(e.residual),0)
OR NOT (a.last_on <=> MAX(e.posted_on))
OR (MIN(e.residual)<0 AND MAX(e.residual)>0);

WITH applied AS (
SELECT tenant_id,charge_id AS entry_id,amount AS amount FROM ledger_allocations WHERE released_at IS NULL
UNION ALL
SELECT tenant_id,offset_id AS entry_id,-CAST(amount AS SIGNED) AS amount FROM ledger_allocations WHERE released_at IS NULL
)
SELECT e.tenant_id,e.id,r.id AS reversal_id,e.reversal_of FROM ledger_entries e
LEFT JOIN applied a ON (a.tenant_id,a.entry_id)=(e.tenant_id,e.id)
LEFT JOIN ledger_entries r ON (r.tenant_id,r.reversal_of)=(e.tenant_id,e.id)
GROUP BY e.tenant_id,e.id,e.delta,e.residual,e.reversal_of,r.id
HAVING e.residual<>IF(reversal_id IS NULL AND e.reversal_of IS NULL,e.delta,0)-COALESCE(SUM(a.amount),0)
OR ABS(e.residual)>ABS(e.delta);

SELECT r.tenant_id,r.id FROM ledger_entries r JOIN ledger_entries original
ON (r.tenant_id,r.reversal_of)=(original.tenant_id,original.id)
WHERE r.delta<>-original.delta OR r.account_id<>original.account_id OR r.reason IS NULL
OR r.bucket<>original.bucket OR original.reversal_of IS NOT NULL;

SELECT e.tenant_id,e.id FROM ledger_entries e
JOIN invoices i ON (e.tenant_id,e.invoice_id)=(i.tenant_id,i.id)
WHERE i.is_sample=1 OR i.balance_minor IS NULL OR e.residual<>i.balance_minor;

SELECT a.tenant_id,a.id FROM ledger_allocations a
JOIN invoice_payments p ON (a.tenant_id,a.payment_id)=(p.tenant_id,p.id)
JOIN ledger_entries e ON (a.tenant_id,a.charge_id)=(e.tenant_id,e.id)
WHERE p.amount_minor<>a.amount OR p.invoice_id<>e.invoice_id
OR (p.reversed_at IS NULL)<>(a.released_at IS NULL);
