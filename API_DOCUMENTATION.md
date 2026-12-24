# HTTP surface
No token API has been shipped. Browser forms use session cookies and CSRF tokens. GET /up is the Laravel health check. GET /dashboard lists current memberships. GET /workspace/{business} requires active verified membership. PATCH on that path accepts name and city for owners. GET /platform and POST /platform/review/{tenant} require platform privileges. Decisions are active, suspended and rejected. Invalid transitions return 409. Editorial GET and POST /platform/pages/{slug} require super privileges.
Future /api/v1 clients must use scoped tokens with independent membership checks and rate limits.

## Browser collection routes
- GET /workspace/{business}/khata requires collectPayments. The view filter supports open, overdue, unknown, paid and collections. The day filter applies to daily collections. Search using q for customer, phone or invoice. Owners may add export=1 for all filtered rows. The local fixture environment alone supports samples=1.
- POST /workspace/{business}/invoices/{invoice}/payments records full, partial or credit mode. Provide the displayed expected balance or unknown, a request UUID, payment method for receipts, partial amount when applicable and a due date when opening a balance. The server obtains operator and business identity from membership. This form also supports a historical receipt date between issue and today.
- POST /workspace/{business}/invoices accepts the same optional payment modes on issue. Omitting payment details leaves the balance unclassified. The transaction and payment use the same request UUID.
