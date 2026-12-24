-- Run in phpMyAdmin with the local utility_businesses database selected.
-- These statements only read the database.
SELECT DATABASE() AS selected_database, VERSION() AS server_version;

SELECT kind, COUNT(*) AS files, SUM(bytes) AS stored_bytes,
       MAX(bytes) AS largest_file, COUNT(DISTINCT tenant_id) AS businesses
FROM attachments WHERE active = 1 GROUP BY kind;

SELECT t.id, t.name, a.id AS logo_id, a.path AS logo_file,
       COUNT(DISTINCT p.id) AS products,
       COUNT(DISTINCT pa.id) AS product_images,
       COUNT(DISTINCT i.id) AS sample_invoices
FROM tenants t
LEFT JOIN attachments a ON a.tenant_id=t.id AND a.kind='logo' AND a.active=1
LEFT JOIN products p ON p.tenant_id=t.id
LEFT JOIN attachments pa ON pa.tenant_id=p.tenant_id AND pa.product_id=p.id AND pa.active=1
LEFT JOIN invoices i ON i.tenant_id=t.id AND i.is_sample=1
GROUP BY t.id,t.name,a.id,a.path ORDER BY t.id;

SELECT i.tenant_id,i.number,i.issued_on,i.business_name,i.business_city,
       i.business_address,i.business_phone,i.business_email,i.logo_attachment_id,
       a.path AS historical_logo,i.customer,i.currency,i.total_minor/100 AS invoice_total,
       l.description,l.quantity,l.unit_price_minor/100 AS unit_price,l.total_minor/100 AS line_total
FROM invoices i
JOIN invoice_items l ON l.tenant_id=i.tenant_id AND l.invoice_id=i.id
LEFT JOIN attachments a ON a.tenant_id=i.tenant_id AND a.id=i.logo_attachment_id
ORDER BY i.tenant_id,i.id,l.id;

-- The following queries should return zero rows.
SELECT i.id FROM invoices i
LEFT JOIN invoice_items l ON l.invoice_id=i.id AND l.tenant_id=i.tenant_id
GROUP BY i.id,i.total_minor
HAVING COUNT(l.id)=0 OR SUM(l.total_minor)<>i.total_minor
    OR SUM(ROUND(l.quantity*l.unit_price_minor,0))<>i.total_minor;

SELECT i.id FROM invoices i
LEFT JOIN attachments a ON a.id=i.logo_attachment_id AND a.tenant_id=i.tenant_id AND a.kind='logo'
WHERE (i.is_sample=1 OR i.logo_attachment_id IS NOT NULL) AND a.id IS NULL;

-- Optional photo coverage. Products created on invoices may have no image.
SELECT p.id FROM products p
LEFT JOIN attachments a ON p.id=a.product_id AND p.tenant_id=a.tenant_id AND a.kind='image' AND a.active=1
WHERE a.id IS NULL AND p.deleted_at IS NULL;

-- Should return zero rows. Include deleted items so their history remains verifiable.
SELECT p.tenant_id,p.id,p.stock_milli,SUM(m.delta_milli) AS posted
FROM products p LEFT JOIN stock_movements m
 ON p.tenant_id=m.tenant_id AND p.id=m.product_id
WHERE p.stock_milli IS NOT NULL
GROUP BY p.tenant_id,p.id,p.stock_milli
HAVING COUNT(m.id)=0 OR SUM(m.delta_milli)<>p.stock_milli;
