# Digital Khata · release and verification notes

## Try the module locally

Sign into the existing grocery or pharmacy fixture at http://127.0.0.1:8018/login. Choose Digital Khata in Sales. The grocery workspace is /workspace/5/digital-khata and pharmacy is /workspace/1/digital-khata. The super admin controls are at /platform/digital-khata.

The two businesses contain separate, synthetic Model Town Store and Lahore Distribution accounts dated 1–5 December 2026. In Reports, select Daily Roznamcha for 5 December. Customer opening for the day is PKR 10,000, payment PKR 5,000 and closing PKR 5,000. Vendor opening is PKR 40,000, payment PKR 10,000 and closing PKR 30,000. The net outstanding position is PKR −25,000. It measures receivables less payables. It excludes advances and does not measure cash flow or profit. A separate grocery counter practice entry for PKR 215.50 is fully paid. These local accounts participate in Digital Khata totals. No historical business invoices were imported.

## Operating model

Each business has one directory with separate customer and vendor sides. A name and normalized mobile fingerprint prevents exact duplicate registrations per side. Customer and supplier lookups use existing invoice and delivery text snapshots where the operator can view them. Confirm the party before linking, especially for common names. Use the original invoice collections screen to establish unclassified invoice payment status.

The signed journal uses integer minor units. Opening, credit, payment and adjustment are separate buckets. Credit increases the balance, payment decreases it, and a negative total means an advance. A cash refund increases the balance by returning a previous advance. Goods returns, discounts and credit notes reduce it. Dashboard balances and open-item residuals are projections updated in the same transaction. Journal dates use the configured business timezone. Statements sum all preceding entries and apply a date and ID ordered SQL window. Roznamcha derives previous and remaining amounts, including inactive days with money outstanding. No midnight carry-forward writes are needed.

A transaction locks the tenant before the account. A request UUID prevents repeated posts. The expected balance rejects stale submissions. Receipts and payments allocate to selected open charges first and apply remaining amounts oldest first. Advances offset new charges. Backdating updates the chronological statement, while existing allocations remain attached to the items the operator actually settled. Aging is current, based on each positive residual, including undated items in the not-overdue bucket. The payment form shows allocations for the selected page of open items. Use another items page to choose another group.

From an eligible invoice select Reconcile outstanding balance. Confirm the amount and choose the existing customer. The link represents only the remaining debt at reconciliation. Prior payments stay on the invoice. Further collections synchronize in either direction. Reversing a linked payment preserves its payment row and reopens the corresponding amount. Authorized collection activity continues syncing already-linked documents even if the panel is later disabled. Direct invoice synchronization and reversals bypass the monthly posting cap to preserve consistency. Linking requires an outstanding, non-sample invoice. Settle old advances first. Stock receipts have quantities only. A vendor link records one operator-confirmed purchase amount per delivery. Manual ledger activity never issues an invoice or moves stock.

Use Correct / reverse and supply a reason. Blank replacement amount posts a reversal dated today. Where supported, entering a replacement amount posts both reversal and replacement on the original business date with the audit timestamp retained. A linked invoice payment requires reversal and re-entry separately. Source invoice and delivery charges cannot be reversed directly. Correct original documents through an approved accounting workflow. Unlinking, invoice cancellation, unpaid invoice discounts and automatic historical imports are outside this release. Archive an account instead of deleting it.

Reminders are live queries and need no scheduler. Business settings provide English, Urdu and Roman Urdu defaults, sender details, text overrides, minimum reminder interval and credit policy. Only an explicit user action prepares a WhatsApp draft. The app logs initiation. It does not track delivery, send automatic messages or publish a financial link. Confirm the recipient. Statement sharing offers a balance message or the authenticated PDF through the device share sheet. The general UI is English. Device-native sharing depends on browser and secure context support.

## Data and access

Migration database/migrations/2026_12_18_000003_digital_khata.php creates ledger_accounts, ledger_entries, ledger_allocations, ledger_reminders and ledger_config. Existing tenants and subscription_plans gain ledger_access JSON. Tenants gain ledger_preferences. Attachments gain ledger_entry_id with the MySQL owner check extended for evidence. Invoice payments gain reversed_at. Composite tenant keys bind entries, allocation pairs, source documents and evidence. Search and reports use scoped models. Account IDs are never used to select a tenant. Uploaded JPEG, PNG or WebP files pass through CompressedImages and are served privately via their entry. No private statement links are persisted.

Global, active plan and business switches are cumulative. The lowest positive configured limit applies. Zero adds no limit. The default is enabled for eligible businesses including trials, with reports and exports available and no additional quota. Set restrictions before admitting users. Counts include archived accounts. Owners have the existing owner privileges. Employees need the relevant side permission plus each action. Super admin usage consists of counts only. There is no branch entity in this application.

New membership permissions
- ledgerDashboard, ledgerCustomer, ledgerVendor
- openCustomer, openVendor, creditCustomer, creditVendor, payCustomer, payVendor
- ledgerAdjust, ledgerReverse, ledgerOverride, ledgerArchive
- ledgerReports, ledgerExport, ledgerRemind, ledgerSettings

Linking business documents additionally requires collectPayments or receiveStock. An employee who can view a side can see that side's transactions. Advanced reports and downloads require their respective grants. Existing invoice permissions and billing routes remain separate.

## Route inventory

All business endpoints below start with /workspace/{business}/digital-khata and run inside the existing authenticated BusinessAccess group.

| Method | Path | Purpose |
|---|---|---|
| GET | / | Dashboard |
| GET | /accounts/{side}, /lookup | Customer or vendor directory and search |
| POST | /accounts, /account/{account}, /account/{account}/archive | Open, edit or archive |
| GET | /account/{account}, /transactions, /reports | Statement, activity and financial reports |
| POST | /entries, /entries/{entry}/reverse | Record, correct or reverse |
| GET | /entries/{entry}/receipt, /entries/{entry}/evidence | Receipt and protected image |
| GET | /reminders | Internal due and limit filters |
| POST | /account/{account}/message | WhatsApp draft initiation |
| GET, POST | /settings | Business preferences |

Document endpoints support export=pdf, export=xlsx or export=print. The super admin uses GET /platform/digital-khata and POST /platform/digital-khata/{scope}/{id} for global, plan or business rules.

## Deployment

No public deployment was performed. Use a staging copy before release. Validate PHP 8.3, MySQL 8 with enforced checks and window support, GD with WebP, mbstring, DOM/XML, ZIP, private file storage and writable Laravel cache and temporary directories. Back up the database, private assets and application key securely and rehearse restoration. Use the previous version's maintenance window for DDL. Existing attachment constraints and invoice indexes can take locks on a busy database. Build assets on a compatible build machine and deploy public/build to cPanel if Node is unavailable there.

    composer install --no-dev --prefer-dist --optimize-autoloader
    composer check-platform-reqs
    npm ci
    npm run build
    php artisan migrate:status
    php artisan migrate --force --path=database/migrations/2026_12_18_000003_digital_khata.php
    php artisan optimize
    php artisan route:list --path=digital-khata

The migration assumes all earlier migrations are installed. Keep APP_DEBUG disabled, LOCAL_MARKET_FIXTURES disabled and the document root at public. Do not run tests or demo setup in production. Review module access and permissions in staging, smoke-test with two businesses, run the read-only verification scripts and confirm backups before opening traffic. Existing production gates still apply. The local Windows policy blocked native Rollup. For this workspace the matching official WebAssembly package was substituted in node_modules only with npm install --no-save --package-lock=false --ignore-scripts --no-audit --no-fund rollup@npm:@rollup/wasm-node@4.71.1 before npm run build. The npm manifest and lock file were not changed.

## Rollback

Disable the module globally first. Stop writes and take a fresh backup before changing versions. With no ledger accounts or reversed payments and only this migration in the latest batch, inspect the rollback plan and run the following under maintenance if required.

    php artisan migrate:rollback --step=1 --path=database/migrations/2026_12_18_000003_digital_khata.php --force

The migration refuses to remove populated journals. With real history, retain the schema and compatible invoice synchronization code, disable the panel and apply a forward fix. Earlier code cannot interpret reversed receipts. For disaster recovery restore the matched application, database, key and private storage in isolation, reconcile all later transactions and obtain operational approval before switching traffic. Never reset the application database.

## File inventory

New files
- app/Models/{LedgerAccount,LedgerAllocation,LedgerConfig,LedgerEntry,LedgerReminder}.php
- app/Services/{Ledger,LedgerAccess,LedgerDocuments,LedgerMessages,LedgerReports}.php
- app/Http/Controllers/{DigitalKhataController,LedgerAdminController}.php
- database/migrations/2026_12_18_000003_digital_khata.php
- resources/views/digital/{accounts,admin,dashboard,nav,party,print,quick,remind,report,settings}.blade.php
- resources/css/system/digital.css, resources/js/digital.js, public/ledger-print.js
- tests/Feature/DigitalKhataTest.php, tests/digital-race.php, tests/digital-market.php, tests/digital-documents.php
- VERIFY_DIGITAL_KHATA.sql and DIGITAL_KHATA.md

Modified files
- composer.json, composer.lock, routes/web.php
- app/Models/{InvoicePayment,Membership,SubscriptionPlan,Tenant}.php
- app/Services/{CollectInvoice,CompressedImages}.php
- resources/views/{components/layout,khata,invoices/show,inventory/show}.blade.php
- resources/css/app.css, resources/js/app.js, VERIFY_COLLECTIONS.sql
- IMPLEMENTATION_PROGRESS.md, TESTING.md and DATABASE_DESIGN.md

Build outputs, private backups, temporary local browser checks and dependency directories are excluded from this source inventory. PDF rendering uses mPDF and XLSX uses OpenSpout. Workbook cells are literal strings for safe text and precision. Rows are read in batches. Large PDFs and browser print jobs still consume memory proportional to document size. Prefer bounded dates or XLSX for long histories. The previous million-row invoice test is not a performance benchmark for the new tables.
