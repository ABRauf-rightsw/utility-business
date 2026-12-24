# Utility Businesses
Target modular monolith. See IMPLEMENTATION_PROGRESS.md for delivered scope.
```mermaid
flowchart LR
 Browser --> Blade --> Routes
 Routes --> PublicCMS
 Routes --> Identity --> PlatformGate --> Billing
 Identity --> Membership --> Subscription --> Policy --> Operations
 Operations --> Metadata
 Operations --> Commerce --> StockLedger
 Commerce --> Journal
 Operations --> Support
 Billing --> SQL
 Operations --> SQL
 SQL --> Outbox --> Workers --> Notifications
 Workers --> Reports
```
Shared MySQL reduces hosting cost but requires explicit isolation. Use database queues and cache initially, Redis and S3 when available. Preserve UTC instants, render Asia/Karachi by default. Integer minor units for PKR, decimal quantities. Keep checkout, locked stock movements, immutable invoice snapshots and balanced postings in one transaction with unique request keys. Reverse via compensating transactions. Queue external effects after commit. Add replicas for stale-tolerant reports only. Route tenant connections before model lookup if measured capacity justifies sharding.

## Design
Manrope, tightly spaced headings, graphite ink, ivory canvas, indigo actions, emerald success, violet-tinted borders. A folded ribbon mark repeats in layered product illustrations. Use CSS tokens, Blade components, native controls, visible focus, keyboard navigation, dark palette and reduced motion. Reserve perspective for marketing.
