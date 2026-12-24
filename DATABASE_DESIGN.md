# Target relationship map
```mermaid
erDiagram
 USERS ||--o{ MEMBERSHIPS : holds
 TENANTS ||--o{ MEMBERSHIPS : grants
 TENANTS }o--|| TEMPLATES : selects
 TENANTS ||--o{ SUBSCRIPTIONS : owns
 PLANS ||--o{ SUBSCRIPTIONS : prices
 SUBSCRIPTIONS ||--o{ PAYMENTS : settles
 TENANTS ||--o{ BRANCHES : operates
 BRANCHES ||--o{ WAREHOUSES : contains
 WAREHOUSES ||--o{ MOVEMENTS : logs
 PRODUCTS ||--o{ MOVEMENTS : tracks
 TENANTS ||--o{ PRODUCTS : sells
 TENANTS ||--o{ PARTIES : knows
 PARTIES ||--o{ DOCUMENTS : receives
 DOCUMENTS ||--|{ LINES : contains
 PRODUCTS ||--o{ LINES : identifies
 DOCUMENTS ||--o{ JOURNALS : posts
 JOURNALS ||--|{ POSTINGS : balances
 ACCOUNTS ||--o{ POSTINGS : groups
 TENANTS ||--o{ MODULES : configures
 MODULES ||--|{ VERSIONS : publishes
 VERSIONS ||--o{ RECORDS : validates
 RECORDS ||--o{ PROJECTIONS : indexes
 RECORDS ||--o{ LINKS : relates
 TENANTS ||--o{ EVENTS : audits
```
Logical entities include future phases. Use tenant-first composite foreign keys for internal links, bigint IDs and tenant-prefixed lookup indexes. Separate sale and purchase lifecycles. Never replicate daily closing balances as new debts.

## Implemented application schema
The first release uses users.platform_role, tenants (including trial status and expiry), memberships (one role per user and tenant), activities (actor and tenant), pages (published body and optional draft), and inquiries (encrypted email and message). Registration metadata and public inquiries belong to the platform. Memberships connect user accounts to workspaces. The subscription, commerce and metadata entities in the diagram remain proposed.

## Product catalog deployed locally
The product catalog is an owner-only subset of the target design. Each definition belongs to one business. The field ID supplies an immutable key such as f17. A product stores validated custom values under that key in products.attributes. Only the current tenant’s field keys are accepted. Visibility is a shared catalog setting. It does not remove a field from validation. Existing rows without a new key render an em dash. Up to 50 fields can be active at once. Owners can reorder, rename, archive and restore definitions.
Database uniqueness covers (tenant_id, sku) and (tenant_id, label). List pagination uses (tenant_id, id). JSON references are checked by application code. There are no foreign keys inside JSON or indexes on custom values. Frequent future filters need typed projections.
Platform posts have unique slugs and a nullable publication time. Images are linked through attachments.


## Laragon catalog revision
The local application uses MySQL 8.4.3 database utility_businesses. The separate utility_businesses_test schema is disposable. No test run should use the application schema for migrations.
- tenants.catalog stores the catalog title, display labels and code/photo options. catalog_version is incremented under a tenant row lock.
- product_fields includes type, required, visible, archived, choices and position. Stable numeric IDs identify values such as f42. A tenant-specific unique label reserves even archived names.
- catalog_versions has one definition snapshot per tenant and version. The approval service provisions the first schema only once.
- products.catalog_version identifies the latest write schema. Edits merge validated active values into the previous attributes so archived data survives.


## Media and issued invoices
The attachments table owns the private file path, MIME type, byte count, dimensions, SHA-256 hash, kind and parent keys. Only platform post covers have a null tenant ID. The unique slot points at one current image per owner. An old logo referenced by a finalized invoice remains in storage with a null slot and active flag. Back up both the database and storage/app/private.
Composite keys check the tenant when linking products to attachments, invoices to logos and invoice items to products and invoices. The web application serves images through authorized parent routes. There is no public business attachment directory.

Invoices store the business name, address, city, phone, email, currency, footer and historical logo ID at issue time. Line descriptions, codes, unit prices and quantities are captured independently of later catalog edits. Amounts use integer hundredths. The number sequence is locked per tenant and duplicate requests are keyed by tenant and request UUID. Sample numbers are outside the normal sequence.

## Inventory and product sales • 17 December 2026

An active product is a tenant-scoped row with deleted_at null. Deletion keeps invoice references, stock history, media and SKU reservations. Source invoice marks a custom line converted into a new item. Its creation time is products.created_at and the originating line stores its ID. An exact name or code reuses an existing active item. Ambiguous matches require explicit selection. Complete any business-specific required fields on the first catalog edit.

products.stock_milli holds the current balance in thousandths of sale_unit. Null means untracked and zero means sold out. Enter an opening count to enable tracking. The stock field, when configured, mirrors the balance in its existing JSON key. Recognized labels are Stock, Stock quantity, Available stock, Stock on hand, Current stock and In stock. Minimum stock and Reorder quantity are independent. Unit, Sale unit and Selling unit supply the unit where configured. Existing valid counts became opening balances. Earlier sales were not deducted retrospectively. Legacy invoice lines have the generic unit because their original unit was never captured.

stock_movements records opening counts, adjustments and sales with business, product, actor, optional invoice, signed change, resulting balance, unit and time. Composite foreign keys constrain the business. The issuer locks the tenant, checks the replay key, resolves products, groups repeat lines and writes all changes in a single transaction. A failed stock check rolls back the whole invoice. Each product has at most one movement per invoice. Samples skip stock and sales reporting.

invoice_items.quantity is DECIMAL(13,3) on MySQL. Each line snapshots sale_unit. Line charges round half up to the nearest minor currency unit. Dashboard reports use issued_on in the business timezone with Monday as week start. Sales are grouped by product ID and unit. Search covers the historical description and SKU as well as current product details.

## Employee access • 17 December 2026
Users keep their global login email and hashed password. The unique (user_id, tenant_id) membership carries role, enabled, owner_provisioned and a JSON array of allowed permission keys. A new account requires an unused email and a confirmed 12–72 character ASCII password. Existing accounts cannot be claimed or have their credentials overwritten through employee administration. Only the active owner of the current tenant can create an employee or edit access. Membership role and tenant come from server code.

An active owner-provisioned employee can use the assigned workspace without an email confirmation. This exception does not set email_verified_at, authorize a platform route or exempt a self-registered owner from verification. BusinessAccess resolves the current membership on every request. Disabling access preserves activity, invoice and movement records.

| Grant | Effect |
|---|---|
| viewInvoices | List, view and print invoices |
| issueInvoices | Includes invoice viewing, item lookup and stock deduction |
| viewProducts | Catalog, product images and stock history |
| createProducts | Includes viewing and creation through catalog or invoice |
| updateProducts | Includes viewing, editing and stock adjustments |
| deleteProducts | Includes viewing and soft deletion |
| viewSales | Business overview charts and product sales report |
| viewActivity | Read the activity log and actor names |

Employee administration, business profile changes and catalog schema changes are reserved for the owner. The eight permissions are allowlisted and default to none. An invoice-only login may search the available catalog and inspect item prices and balances for checkout. A typed item must match an existing name or code unless createProducts is granted.

## Public subscription plans • 17 December 2026
subscription_plans is a platform-wide price list. Each unique term has a name, months, currency, price_minor in paisa, active flag and timestamps. The seeded 1, 6 and 12 month records hold 100000, 500000 and 800000 paisa. The public query returns active PKR plans sorted by term. Savings compare each term with the current monthly amount multiplied by the number of months.

Only the plan duration is used to look up the suggested enquiry text. An enquiry does not change membership, tenant status, expiry, subscription or payment records. Existing tenants retain their access settings. The migration adds the price list and updates untouched CMS pages while leaving drafts and previously edited rows alone. The migration rollback drops the price list but retains CMS content. Restore the private pre-upgrade snapshot for an exact content rollback.

## Receiving and inventory review • 17 December 2026

A new stock_receipts header stores tenant, recorder, supplier, delivery reference, request UUID and a normalized payload hash. Stock movements double as delivery lines. Each movement references the receipt through (tenant_id, receipt_id) and the product through (tenant_id, product_id). The delivery line keeps the original item code, name, unit, received quantity and resulting balance. The previous balance is the resulting balance minus the change. A unique business, receipt and product key prevents duplicate lines. Supply a supplier and reference together for duplicate detection across separate forms. Without a supplier reference only repeated submissions of the same request key are deduplicated.

ReceiveStock posts under a tenant row lock followed by ordered product locks. It checks current permissions inside the transaction. The whole receipt, movements, balances and activity are committed together. An invalid product, excessive balance or other failure rolls back the entire delivery. Only existing tracked products may receive deliveries. Use a distinct product code for each batch with a different date. No purchasing cost, supplier payable or payment is created.

The nullable product_fields.inventory_role links one field per business to stock, unit, minimum or expiry. Roles are assigned when provisioning or creating a field and persist across renames. The upgrade maps the first matching active field in catalog order. It preserves the original JSON values. Minimum stock and Reorder at feed products.reorder_milli. Reorder quantity is a different concept and is excluded. Expiry date and Best before feed products.review_on. Indexes support business, deletion status and date or balance filtering. One aggregate query computes the filtered tab totals and supplies the page total.

Stock is low when positive and at or below the configured level. Zero is sold out. Null means untracked. Date review includes dates through the next 30 days in the business timezone plus overdue dates, excludes zero balances and includes untracked products so an unknown count cannot hide a date. These reminders do not block a sale or send messages.

The receiveStock grant includes product viewing and receipt history. It cannot change opening balances, adjust stock or edit catalog records. Owners and users with updateProducts can enter opening counts for up to 20 currently untracked items in a single transaction. An omitted count leaves the product untracked. Starting the same item twice is rejected. Use VERIFY_STOCK.sql in phpMyAdmin for read-only reconciliation.

## Manual subscription billing
The platform owns subscription_plans and payment_accounts. Account titles and numbers use Laravel encrypted casts. Keep the application encryption key available when restoring backups. An approved business uses tenants.expires_at for access. A null subscription_plan_id indicates no paid plan has been approved. The plan key records the most recently approved purchase. Early purchases extend the current term and subscription_requests records the individual start and end dates.

Each subscription_requests row belongs to one tenant. It snapshots the selected PKR price in paisa, term, plan name and encrypted destination. It records the submitting user, encrypted transfer reference, payment date, decision, reviewer, time and confirmed amount or rejection note. The nullable pending slot limits each tenant to one open request. A unique keyed digest of provider account and normalized reference prevents reuse across tenants. Rejection releases the digest for correction. The super admin review locks the business and request before updating access, history and activity in one transaction. No automatic debit, receipt upload or provider API is involved.

## Customer khata and payment history • 17 December 2026
An invoice retains its original total and item snapshots. The nullable balance_minor and due_on fields capture collection state. A null balance identifies an invoice with unconfirmed payment status. Zero means paid. An open positive balance requires a due date on or after issue. On settlement the due date is cleared. No existing payment state is inferred. Partial and full payments append invoice_payments entries. A credit opening records an activity, without a zero-value payment. Amounts use integer paisa. A payment records its method, local receipt date, operator, invoice and tenant. This ledger is independent of subscription transfers.

The composite invoice reference prevents payment rows pointing to another tenant. The unique request key is scoped to the tenant. Collection locks one invoice, checks the expected balance, then commits payment, updated balance and activity together. Initial payment validation occurs inside the invoice transaction so a failed collection rolls back the bill and stock changes. No automatic debit or message is sent. Employees require collectPayments. Only owners can export. The filtered CSV applies tenant scopes before streaming and reads in batches of 500.

Invoice indexes start with tenant and sample status, then either due date or balance. Collections index the tenant, receipt date and method. Run VERIFY_COLLECTIONS.sql against the selected schema to summarize and reconcile balances and line totals. Execute against a replica or during a quiet period for a large full-history reconciliation.

## Digital Khata • 18 December 2026
The authoritative journal uses ledger_entries.delta in signed minor units, ordered by posted_on then id. The ledger_accounts.balance cache and charge or offset residuals are transactionally synchronized. Ledger allocations track how payments and advances offset debt. A reversal releases affected allocations, records a compensating entry and reapplies remaining offsets. Ledger rows do not record stock movements. The attachment owner constraint and composite references enforce evidence ownership and tenant boundaries. Source invoice payments remain individually identifiable, including reversed rows. See DIGITAL_KHATA.md for schema, signed amount rules, integration boundaries, deployment and rollback. VERIFY_DIGITAL_KHATA.sql performs read-only reconciliation.
