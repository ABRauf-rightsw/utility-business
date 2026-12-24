# Utility Businesses | Pakistan search and pricing plan

24 December 2026 · English content for Pakistan · https://utilityspacetool.online/

## Search priorities

The priority order reflects product fit, purchase intent and the types of pages returned by web searches. It does not estimate monthly search volumes, difficulty scores or ranking positions. No private Search Console, Ads or paid keyword data was available. The research sampled English and Roman Urdu terms. Search results can differ by city, language and device.

| Priority | Search phrases to test | Primary page | What the visitor gets |
|---|---|---|---|
| 1 | Utility Businesses, Utility Businesses Pakistan, Utility Businesses inventory | / | Brand, inventory, sales and Khata overview |
| 1 | digital khata Pakistan, udhaar and jama, customer and supplier ledger | /business/digital-khata-software | Invoice and collection example with an outstanding balance |
| 1 | online inventory management software Pakistan, inventory software for small businesses, stock management software for shops | / | Product overview, stock example, pricing and trial |
| 1 | inventory management software price in Pakistan, monthly shop software price, billing software cost PKR | /pricing | Full term prices, savings, trial rules and prefilled enquiry |
| 1 | kiryana store software Pakistan, karyana shop billing, grocery stock management | /business/kiryana-store-software | Loose goods and sealed packs on the same bill |
| 1 | pharmacy inventory software Pakistan, medical store stock management, medicine batch and expiry records | /business/pharmacy-management-software | Distinct item codes, strip counts and manual expiry review |
| 1 | online billing software for shops Pakistan, invoice with shop logo, PKR invoice and inventory | /business/shop-invoicing-software | Worked invoice, stock implications and printing |
| 2 | how to keep shop inventory online, opening stock calculator, stock balance after sales | /business/inventory-management-software | Interactive calculator and shelf reconciliation |
| 2 | wholesale inventory software Pakistan, carton to piece stock calculation | /business/wholesale-management-software | Quantity and price conversions |
| 2 | cashier billing permissions, employee access to inventory | /business/employee-management-software | Safe cashier setup and revocation |
| 2 | product codes for small shops, product catalog fields, product photo tips | /blog | Three existing how-to articles |

## What the research changed

- Searches for Pakistani inventory software returned both general product pages and pricing comparisons. [Vaypar](https://www.vaypar.pk/) and [AIM](https://aim.int.com.pk/) illustrate the local billing and stock vocabulary. [Smart Stock](https://smartstock.pk/pricing.html) illustrates the separate pricing intent. The homepage explains the workflow, while Pricing gives total amounts for each term.
- Results such as [BazaarMint](https://www.bazaarmint.com/kiryana-store-software) and [Sabt](https://sabt.pk/retail-pos) use kiryana, grocery and billing language. One guide addresses grocery units, with no duplicate pages for alternative spellings or cities.
- [Pharma Khata](https://pharmakhata.pk/pharmacy-inventory-software) and [Nigraan](https://nigraansoftware.com/pharmacy-inventory-software/) focus on batches and expiry. This app can record dates and separate batch codes. The guide makes manual checking explicit. Avoid promising automated expiry alerts.
- [InvoicePK](https://www.invoicepk.com/) and [eInvoices](https://einvoices.pk/) show strong tax integration intent for generic invoicing searches. Target printable shop invoices, logo branding and inventory deduction. Avoid claims of FBR integration, payment processing or tax compliance.
- Roman Urdu queries such as “dukan ka hisab kitab kaise rakhen” also surface [ledger and accounting advice](https://digitalhisaab.com/blog/dukan-ka-hisab-kitab-kaise-rakhen/). Test interest in “dukan ka stock kaise check karein” before commissioning a localized guide. Full credit accounting and offline POS are outside the current product.

## Pricing stored in Laragon

The subscription_plans table uses integer paisa. The homepage and pricing page use the same active PKR records as the plan enquiry and pricing structured data.

| Duration | Total | Saving against monthly |
|---|---:|---:|
| 1 month | PKR 1,000 | — |
| 6 months | PKR 5,000 | PKR 1,000 |
| 12 months | PKR 8,000 | PKR 4,000 |

The 14-day trial still starts at approval. The enquiry form does not take payments, create a subscription, enable automatic renewal or change existing expiry dates.

## Launch and measurement

1. The live homepage, robots file and sitemap returned HTTP 200 on the supplied domain. Before this patch, all three pointed search engines to a different domain. Check again after publishing.
2. Follow DEPLOYMENT.md using a separate production database. Keep the public host inaccessible to demo logins. Configure the production origin and consolidate www, HTTP and duplicate paths using permanent redirects. See [Google canonical guidance](https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls).
3. Confirm HTTPS responses for /, /pricing, /robots.txt and /sitemap.xml without authentication. Validate the structured data on the deployed pages. No fabricated ratings or reviews are included. Schema does not guarantee a rich result.
4. [Verify a Search Console domain property](https://support.google.com/webmasters/answer/9008080) and [submit the sitemap](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap). Inspect the homepage, pricing page and three primary trade guides. Track exclusions and the selected canonical for each URL. [Google’s SEO guide](https://developers.google.com/search/docs/fundamentals/seo-starter-guide) makes clear that no specific position can be promised.
5. After four weeks of impressions, compare Pakistan mobile and desktop results by query and landing page. Record impressions, clicks, CTR and position. If two pages compete for the same query, sharpen the distinction between the product overview and the tutorial. If impressions are high but clicks are low, review titles against actual queries. Repeat at 8 and 12 weeks.

## Future AdSense preparation

- Prioritize substantial, original articles that solve a real shop problem. Add a worked physical count reconciliation, a pack-size conversion worksheet and a guide to reading a daily sales report. Use original screenshots with synthetic examples. Evaluate each page against [Google’s readiness guidance](https://support.google.com/adsense/answer/7299563).
- Keep ads away from private workspaces, forms, checkout, account recovery, invoices, low-content pages and navigation controls. Review [Google Publisher Policies](https://support.google.com/adsense/answer/10502938) before enabling placements.
- Replace preview policy copy with accurate operator, privacy, support and retention details before launch. Before any advertising scripts run, review applicable consent requirements and [Google advertising cookie disclosures](https://support.google.com/adsense/answer/1348695). No ads, tracking tags, publisher ID, ads.txt or AdSense submission were added.

## Keyword research by category (Help Center and support release)

18 December 2026 update. **No search volume, keyword difficulty, CPC or competitor traffic figure is given anywhere in this document because none was measured.** Every phrase below is a candidate to validate in Google Search Console (after launch) or Google Keyword Planner. Treat the "Evidence" column as the reason the phrase was chosen, not as demand data.

| Category | Candidate phrases | Evidence | Status |
|---|---|---|---|
| Primary | inventory management software Pakistan · stock management software for shops · billing software Pakistan | Product scope, competitor page titles listed above | Unverified volume |
| Secondary | online invoice software PKR · digital khata app · shop management software · employee access billing software | Shipped features (invoices, khata, permissions) | Unverified volume |
| Long-tail | inventory software for kiryana store · track stock by weight kg · invoice with shop logo in PKR · cashier login with limited access | Specific shipped behaviour (fractional stock, branding, abilities) | Unverified volume |
| Question | how to keep shop inventory online · how to make an invoice for a shop · how to manage customer credit · is inventory software safe | Questions answered by Help Center articles | Unverified volume |
| Commercial | inventory software price in Pakistan · billing software monthly price PKR · inventory software free trial | Pricing page, published PKR plans, 14-day trial | Unverified volume |
| Local | inventory software Lahore · billing software Karachi | City is a registration field; no city-specific features | Do not create city pages (doorway risk) |
| Roman Urdu | dukan ka hisab kitab · udhaar khata · stock kaise check karein · bill kaise banaye | Sampled results above; assistant handles these phrasings | Unverified volume; content in English with Roman Urdu variations in the assistant only |
| Industry | pharmacy inventory software · wholesale stock software · restaurant billing software · motorcycle showroom software | Existing trade guides | Unverified volume |
| Navigational | utility businesses login · utility businesses help · utility businesses WhatsApp | Brand terms | Measure after launch |
| Avoid | FBR integrated POS · GST invoice software · barcode POS · offline POS · accounting software | Features not shipped. The assistant falls back to WhatsApp for these | Do not target |

### Page-wise keyword map

One primary intent per URL. Help articles answer "how" questions and link to the commercial page instead of competing with it.

| URL | Primary intent | Secondary phrases | Notes |
|---|---|---|---|
| / | inventory management software Pakistan | stock and billing software for shops | Product overview |
| /pricing | inventory software price in Pakistan | monthly, six-month and annual plans, free trial | Owns all price intent |
| /features | inventory and invoice software features | khata, permissions, reports | |
| /business/kiryana-store-software | kiryana store software | grocery stock by weight | |
| /business/pharmacy-management-software | pharmacy inventory software | medical store stock | Never promise automated expiry alerts |
| /business/shop-invoicing-software | invoice software for shops | invoice with logo, PKR | |
| /business/digital-khata-software | digital khata software | udhaar, customer credit | Commercial. The khata help article is the how-to |
| /help | inventory software help center | guides, support | Hub for all help articles |
| /help/{category} | topic hub (account, billing, stock, invoices) | | Lists articles, no thin copy |
| /help/getting-started/business-registration | how to register a business account | trial approval | Links to /register |
| /help/invoices-khata/create-invoice | how to make an invoice for a shop | print bill, PKR invoice | Links to the invoicing guide |
| /help/invoices-khata/manage-customers | how to manage customer credit | record partial payment | Links to the khata page |
| /help/billing/subscription-plans | which plan to choose | | Support intent. Links to /pricing. If Search Console shows it competing with /pricing, set "Hide from search engines" on the article in the console |
| /faq | frequently asked questions | | FAQPage markup only here, built from articles marked FAQ |
| /contact | contact support | WhatsApp support | |
| /privacy, /terms, /cookies, /disclaimer, /refund, /subscription | policy pages | | Indexable but not targeted |

### Cannibalization and stuffing safeguards

- Titles are unique across all sitemap URLs (enforced by PublicSeoTest and the Search and SEO audit).
- The SEO console flags duplicate titles, duplicate descriptions, missing or short descriptions and long titles.
- Help Center search results (/help?q=) and /support/* send noindex and are blocked in robots.txt.
- Keywords and question variations stored on help articles are used only by the assistant. They are never printed as hidden text or meta keywords.

## AdSense readiness checklist

| Requirement | Status |
|---|---|
| About, Contact, Privacy, Terms, Disclaimer, Cookie policy | Present with accurate copy (data file public_pages_20261218.php) |
| Help Center and FAQ | 26 articles in 7 categories, FAQ page with FAQPage markup |
| Clear navigation and footer links to policies | Done |
| Original, substantial content | Partly. Blog has three articles. Add the articles listed under "Future AdSense preparation" |
| Working domain over HTTPS | HTTPS returned 200. Verify canonical URLs again after deploying. |
| Operator identity and contact details on Contact/About | Review before applying |
| No ads, ads.txt, publisher ID or ad scripts | Confirmed. `x-ad-slot` renders nothing unless `ADS_ENABLED=true` and a valid `ADSENSE_CLIENT` are set |
| Consent notice, cookie policy and CSP update before ads | Required before enabling. Not done |

Approval is decided by Google. Meeting this checklist does not guarantee it.
