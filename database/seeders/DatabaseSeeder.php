<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('local') && config('business.local_market')) {
            $this->call(SuperAdminSeeder::class);
        }
        $articles = [
            'clean-product-list' => ['Preparing a clean product list', 'Catalog', "Start with one row per sellable unit. Give each size its own stable code. Keep the code in a text column to preserve leading zeros.\n\nCount sealed packs separately from open units and record how many pieces make a pack. Reconcile the list against the shelf before using it as opening stock."],
            'choosing-product-fields' => ['Which product details deserve a column?', 'Workspace guide', "Start with a question you ask every day. If customers ask whether a shirt is available in navy, add a Color field. If you regularly check an expiry date, choose a date field instead of entering free text.\n\nIn Products, open Fields & columns. Add the label and type, then mark it required only when every new product has that detail. Existing products will keep their previous values.\n\nUse Hide column for details you need to collect but rarely read. The field remains on the entry form."],
            'photo-tips' => ['Take clearer catalog photos with your phone', 'Photography', "Place the product beside a window with a plain sheet behind it. Turn off the flash and move the item until the label is free of reflections.\n\nLeave a little space around the edges. Tap the printed label to focus and check the smallest lettering before uploading.\n\nChoose a JPG, PNG or WebP under 8 MB and 16 megapixels. The workspace automatically compresses the photo. Keep your original if you need it for print."],
        ];
        foreach ($articles as $slug => [$title,$category,$body]) {
            DB::table('posts')->insertOrIgnore(compact('slug', 'title', 'category', 'body') + ['published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        }
        $pages = [
            'home' => ['Utility Businesses', 'Give your team a shared workspace for business details, access and activity. Built for businesses across Pakistan.'],
            'about' => ['About Utility Businesses', 'A shop owner in Lahore and a distributor in Multan need different tools. We’re building a shared foundation that gives each business its own space, with a choice of industry and controlled access from day one.'],
            'features' => ['Inside your workspace', 'Business profile\nKeep your trading name and city up to date. Each business starts with PKR and Pakistan time.\n\nAccess controls\nVerify your email and see only the workspaces linked to your account. Owners can edit the profile and review activity.\n\nActivity history\nReview profile updates and access decisions with local timestamps.'],
            'solutions' => ['Business solutions', 'Start with a business profile and choose an industry. The same account can belong to multiple independent workspaces. Check the guides below for practical ways to plan your records before migrating.'],
            'industries' => ['Choose your industry', 'Select your main activity during registration. Choose Custom for a mixed business. The selection classifies your application. Industry-specific tools are still in development.'],
            'pricing' => ['Workspace preview', '14 days from approval • PKR 0\n\nExplore business profiles, workspace access and owner activity history. No card or bank transfer is needed. Access ends automatically. Paid plans are not open for purchase.'],
            'demo' => ['Sales calculator', 'Explore how daily sales change with order volume and average order value. Figures are illustrative. No transaction is created.'],
            'how-it-works' => ['From application to access', '1   Enter your contact and business details.\n\n2   Verify your email from the same signed-in browser.\n\n3   Open My businesses to check the review decision. After approval, open your workspace to manage your profile.'],
            'faq' => ['Frequently asked questions', 'When does access start?\nAfter email verification and approval.\n\nDo I need a payment receipt?\nNo payment is required for preview access.\n\nCan my team change the business name?\nOnly the owner can edit business details.'],
            'contact' => ['Contact us', 'Sign in to check the status of your application. For help with verification or account recovery, visit the help center. Use the form below for other questions.'],
            'help' => ['Help center', 'Missing verification email? Sign in, check your spam folder, then request another link.\n\nForgot your password? Choose Forgot password on the sign-in screen. Reset links expire.\n\nWorkspace unavailable? Check the status and expiry shown under My businesses.'],
            'blog' => ['Field notes', 'Practical guides for running a business in Pakistan.'],
            'privacy' => ['Preview privacy notice', 'Registration collects a name, email, phone, city and business details for account access and review. Owners can see profile activity. Authorized reviewers can see registration details. Use test information during local evaluation.'],
            'terms' => ['Preview terms', 'Use only details you are authorized to provide. Keep account credentials private. This evaluation build is under development and should not be used as a system of record.'],
            'refund' => ['Refund policy', 'Preview access carries no charge. Do not send money to anyone offering approval. There is no paid checkout in this release.'],
            'subscription' => ['Subscription policy', 'Preview access lasts 14 days from approval. There is no automatic charge or renewal. Expiry blocks workspace access and leaves the business profile stored.'],
            'pharmacy-management-software' => ['Planning pharmacy stock records', 'Keep a separate row per batch and strength. Record pack size, expiry and receipt date together. When counting loose strips, convert them to the same base unit as unopened packs before comparing totals.'],
            'restaurant-management-software' => ['Restaurant order records', 'Give each order a stable ticket number. Separate kitchen preparation from payment so a split bill never counts as two meals. Track wastage separately from fulfilled portions.'],
            'motorcycle-showroom-software' => ['Showroom delivery checklist', 'Match the engine and chassis numbers to the delivery documents. Record the booking deposit once and deduct it from the amount due at handover. Track registration separately from delivery.'],
            'retail-pos-software' => ['Preparing a retail till', 'Record opening cash before the first sale. At closing, compare counted cash against opening cash plus cash sales less refunds and withdrawals. Reconcile wallet receipts separately.'],
            'inventory-management-software' => ['Counting stock across locations', 'Label each shelf and freeze transfers while counting it. Record in-transit goods once under a separate location. Investigate discrepancies before posting an adjustment.'],
            'digital-khata-software' => ['Keeping a digital Khata', 'Give customers with similar names distinct references. For each sale on credit, record a debit. Enter each Jama against the same customer. Carry the calculated balance forward without posting a second debit.'],
            'wholesale-management-software' => ['Produce wholesale records', 'Record gross weight and empty crate weight separately. Agree on the unit used for the mandi rate. Allocate freight and commission before comparing lots by margin.'],
            'employee-management-software' => ['Planning staff access', 'List the actions required during each shift. Separate issuing a refund from reviewing it. Check branch assignments whenever staff move, and remove access at the end of employment.'],
        ];
        $pages = array_replace($pages, require database_path('data/public_pages_20261217.php'), require database_path('data/public_pages_20261218.php'));
        foreach (require database_path('data/manual_billing.php') as $slug => [$previous,$replacement]) {
            $pages[$slug][1] = $replacement;
        }
        foreach ($pages as $slug => [$title,$body]) {
            DB::table('pages')->insertOrIgnore(['slug' => $slug, 'title' => $title, 'body' => str_replace('\\n', "\n", $body), 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
