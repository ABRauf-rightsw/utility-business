# Delivery gates
- [ ] 1 Foundation. Identity, tenant isolation, permissions, public site, design and platform console. Test access matrix and responsive layouts.
- [ ] 2 Registration. Owner → business → template → plan → private proof → review → transactional provisioning. Test duplicate approval. Subscription pending → active → grace → expired or renewed. Verify limits and suspension each request.
- [ ] 3 Metadata engine. Build versioned editors, relationships and tables. Test schema retirement, expressions and export permissions.
- [ ] 4 Commerce. Catalog, parties, warehouses, purchases, POS, invoices, payments. Race last-unit sales and duplicate receiving on MySQL.
- [ ] 5 Finance. Branches, expenses, Khata and double entry. Verify balanced reversals and period locks.
- [ ] 6 Templates. Configure 30 industries and verify specialty workflows against shared engine.
- [ ] 7 Reports, automation, HR, tasks, support, imports, notifications, localization and PWA. Test retries and isolation.
- [ ] 8 Release. API, security, a11y, SEO, load, recovery drills, demo fixtures, CI artifact and cPanel smoke tests.
Each gate depends on verification of its predecessor. Unchecked items are outstanding.

## Build record • 16 December 2026
- [x] Laravel 13.47 on PHP 8.3.33, Composer lock, Vite assets, project Git initialization and SQLite migrations.
- [x] Session login, verification, reset, server-resolved memberships, workspace activity scope, owner policy, reviewer and super gates.
- [x] Public page bodies and homepage introduction with draft publishing, eight industry guides, interactive projection calculator, theme control, sitemap and encrypted contact inbox.
- [x] Owner application, 30 industry labels, manual trial decision, suspension and reactivation. Trial duration is a provisional 14 days. No money moves.
- [x] Local feature checks and desktop and phone homepage inspection.
- [ ] Foundation closeout requires MySQL integration coverage, account management and session controls, editable navigation, homepage blocks, titles and metadata, and responsive and accessibility coverage beyond the homepage. The help center currently has one seeded page. Legal copy is for evaluation only.
- [ ] Registration scope remaining includes multi-step onboarding, logos, full business information, administrator notifications, decision emails, editable plans, private proof storage, manual verification, renewals, grace, quotas and template provisioning. No payment details were supplied or invented.
- [ ] Phases 3 through 7 remain outstanding except the catalog subset described below. The calculator stores no transactions. No custom record runtime, stock, POS, ledger, reports, operational templates, support ticket conversations or automation have shipped.
- [ ] CI and cPanel runbook drafted. GitHub run, ZIP inspection, staging deployment, SMTP, backups, recovery, security review and benchmarks remain outstanding. No remote configured or production credentials installed.


## Design and catalog update
- [x] New public homepage, searchable industry selector, responsive dashboard navigation and Super Admin blog editor. Three articles seeded. Saving a published post as a draft unpublishes it.
- [x] Approved owner catalog creation and pagination, tenant-specific form inputs, four field types and table visibility controls. Business profile logo, product photo and article cover compression.
- [ ] Product editing, deletion, price and inventory management, dynamic filters, typed projections, field retirement, schema history and the general module builder still require implementation. Registration logos are still pending. This slice does not close the original release gates.

## Laragon update
- [x] Dedicated MySQL 8.4.3 application and test databases, seven migrations, local owner fixtures and repeated checks across all 120 categories. See LOCAL_TEST_REPORT.md.
- [x] Tenant-specific layouts with 13 field types, label and order controls, column visibility, archive and restore, configurable code entry and photo support, item editing and schema snapshots.
- [ ] No inventory movement engine, POS, accounting, typed projections, general-purpose module builder or paid subscription engine yet. Release certification and load testing remain open. This update supersedes earlier catalog and database status entries.

## Attachment and invoice update
- [x] Dedicated attachments table, compressed media fixtures, printable branded invoices, line snapshots and tenant-scoped invoice numbering. All nine migrations applied to the local MySQL database.
- [ ] Mixed payments, returns, tax and discount calculations, fractional quantities, stock posting, accounting and application-generated PDF downloads remain pending. Browser print supports saving to PDF.

## Catalog and inventory update • 17 December 2026
- [x] Product editor and field manager dialogs, draft preservation across schema changes, searchable and paginated catalog, confirmed soft deletion, invoiced custom products and tenant-scoped stock history.
- [x] Single-location balances in thousandths, fractional invoice lines, transactional deductions and product sales summaries by period. See TESTING.md for local results. This supersedes earlier notes on product editing, deletion, stock posting and fractional quantities.
- [ ] Commerce remains partial. Warehouse transfers, purchasing, returns, POS, integrated payments and accounting are open. This update does not certify concurrent last-unit races, performance, accessibility or deployment. All original phase gates remain in place.

## Business workspace and employees • 17 December 2026
- [x] Separate overview, product sales, profile, activity log and employee pages. Weekly totals and top product charts exclude samples. The daily chart spans seven local calendar days.
- [x] Owners can assign initial employee credentials, change eight permissions per membership, and disable access. Separate invoice issue and product creation grants prevent unauthorized catalog creation through invoicing. Activity records identify the acting team member.
- [ ] This slice does not close the release gates. Shared-account invitations, bulk employee import, configurable role templates and full session management remain outside this update.

## Public search and price catalog • 17 December 2026
- [x] Pakistan search research, stock calculator, shop and industry guides, public page titles, canonical URLs, structured data, sitemap, private route exclusions and subscription pricing in PKR. See SEO_RESEARCH.md and TESTING.md.
- [x] The local site presents monthly, six-month and annual options with an enquiry link. The application still uses the approval-based 14-day trial.
- [ ] Paid activation, renewals and payment verification remain separate release tasks. Domain resolution, deployment, Search Console verification, Google indexing and AdSense review are outstanding. Phase gates remain open.

## Inventory receiving and local administrator • 17 December 2026
- [x] Bulk opening counts, inventory alerts, stable field roles, searchable multi-item delivery receipts and scoped receiving permissions. The two-worker MySQL checks for duplicate receiving and simultaneous last-unit sales passed. Single-location quantities only. No purchase ledger or supplier payment is implied.
- [x] SuperAdminSeeder creates the dedicated local operator for the loopback market fixture. The default local market seed calls it. Existing logins are never promoted or reset. Run platform:create separately for a production operator. All original release gates remain open.

## Manual subscriptions • 17 December 2026
- [x] Verified owners can renew expired workspaces. Super admins maintain receiving accounts and confirm or reject transfers. Access checks still require an active business with time remaining.
- [x] Backed up Laragon, applied the subscription migration and verified the application data. See TESTING.md. Receiving accounts remain disabled until the operator enters and enables verified details. Existing release gates remain open.

## Customer credit and collections • 17 December 2026
- [x] Verified tenant-isolated customer credit, partial and full payments, due dates, daily collection totals, employee collection privileges, owner CSV downloads and responsive paginated lists.
- [x] Local market practice data retained. Review TESTING.md for evidence. Existing release gates remain open. No external payment, accounting reconciliation with a bank, automated reminder or reversal workflow is implied.

## Interface redesign • 17 December 2026
- [x] New design system and layouts for the public site, auth pages, business workspace and platform console. Behaviour, routes and permissions are unchanged. Review TESTING.md for evidence. Existing release gates remain open.

## Support assistant, Help Center, WhatsApp and SEO console • 18 December 2026
- [x] Rule-based support assistant (no paid AI) answering only from published Help Center articles, with exact WhatsApp fallback, lazy-loaded widget, rate limits, redacted analytics with 90-day pruning and no access to business records. Verified for two tenants.
- [x] Help Center (/help, categories, articles, search), FAQ page markup, WhatsApp click-to-chat (+92 308 8591793) in the footer, contact page, Help Center, assistant, workspace menu and 404 page.
- [x] Super admin modules: Support assistant (settings, analytics, unanswered questions, categories), Help Center article editor and Search and SEO (per-page overrides, audit, verification, optional GA4, sitemap toggles). Plain text only, no HTML or script fields.
- [x] Backed up Laragon, applied 2026_12_18_000001_support_center and 2026_12_18_000002_privacy_support_notice to utility_businesses and verified the data. See TESTING.md. The scheduler must run `schedule:run` for analytics pruning. Existing release gates remain open.

## Digital Khata • 18 December 2026
- [x] Added customer and vendor accounts, signed journal, allocations, credit limits, reversals, private evidence, invoice and stock receipt reconciliation, dashboard, daily balances, reminders, reports, documents and entitlement controls. The invoice collections workflow remains available.
- [x] Validated locally on SQLite and Laragon MySQL. See TESTING.md, VERIFY_DIGITAL_KHATA.sql and DIGITAL_KHATA.md. No automatic historical import or live deployment. The existing release gates remain open.

## Opt-in live market demo
- [x] Added a separate LiveDemoSeeder, a registry of disposable workspaces and CLI commands for listing logins and confirmed cleanup. See TESTING.md. Production seeding and launch remain operator actions.

## Market business seeding
- [x] MarketBusinessSeeder supersedes LiveDemoSeeder. Standard businesses use normal owner, inventory, invoice, payment and Khata flows. A separate list of generated IDs supports repeat runs and cleanup. Legacy demo cleanup remains available. See TESTING.md for local verification.

## Production search visibility
- [x] Updated the domain, public metadata, sitemap filtering, structured data, internal links and Digital Khata guide. Local checks are recorded in TESTING.md. Deployment and Google Search Console verification remain pending.

## Super admin business access
Approved businesses with verified, enabled owners can receive a 14-day trial reset or a published PKR plan from Manage access. Terms queue after existing access. Pending transfers require review first. Grants are audited separately from payments and preserve the current ledger rules until the next term begins. Deploy with the access_grants migration before serving requests.
