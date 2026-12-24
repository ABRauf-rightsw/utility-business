<?php

namespace App\Services;

use App\Models\HelpArticle;
use App\Models\HelpCategory;
use App\Models\Post;
use App\Models\SeoOverride;
use App\Models\SubscriptionPlan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Public page metadata: fixed defaults, administrator overrides and the indexable page inventory.
class SeoMeta
{
    private const CACHE = 'seo_overrides_v1';

    public const HOME = ['Inventory & Billing Software in Pakistan', 'Utility Businesses helps Pakistani shops track stock, print PKR invoices and manage digital khata for customers and suppliers. Try 14 days after approval.'];

    public const INDUSTRIES = ['Inventory software by industry in Pakistan', 'Find your trade and compare catalog fields for grocery stores, medical stores, clothing shops and wholesalers in Pakistan.'];

    public const BLOG = ['Inventory and billing guides for Pakistani shops', 'Learn to count stock, choose catalog fields and prepare product photos with practical guides for small businesses in Pakistan.'];

    public const HELP = ['Help Center for inventory, invoices and khata', 'Step-by-step answers for registering, adding products, tracking stock, issuing invoices, managing the customer khata and renewing your subscription.'];

    public static function flush(): void
    {
        Cache::forget(self::CACHE);
        app()->forgetInstance('seo.overrides');
    }

    public static function overrides(): array
    {
        if (app()->bound('seo.overrides')) {
            return app('seo.overrides');
        }
        try {
            $overrides = Cache::rememberForever(self::CACHE, fn () => SeoOverride::all()->keyBy('path')->map->only(['title', 'description', 'og_title', 'og_description', 'og_image', 'canonical', 'noindex'])->all());
        } catch (QueryException) {
            return [];
        }
        app()->instance('seo.overrides', $overrides);

        return $overrides;
    }

    public static function currentPath(): string
    {
        return '/'.ltrim(request()->path(), '/');
    }

    public static function override(?string $path = null): ?array
    {
        return self::overrides()[$path ?? self::currentPath()] ?? null;
    }

    public static function noindex(?string $path = null): bool
    {
        return (bool) (self::override($path)['noindex'] ?? false);
    }

    public static function pricingDescription($plans): string
    {
        return $plans->map(fn ($p) => $p->name.' '.$p->displayPrice())->implode(', ').'. Compare inventory and billing software plans for Pakistani businesses. Try 14 days after approval.';
    }

    public static function pageDescription(string $body): string
    {
        return Str::limit(Str::squish($body), 145);
    }

    public static function pageMeta(object $page): array
    {
        return match ($page->slug) {
            'digital-khata-software' => ['Digital Khata Software in Pakistan', 'Record customer udhaar, jama and supplier payments online. Link unpaid invoices to your digital khata and check overdue balances in PKR.'],
            'pharmacy-management-software' => ['Pharmacy Inventory Software in Pakistan', 'Set up a medical store catalog with medicine batches, expiry dates and strip counts. See how a sale changes the stock for one batch.'],
            'kiryana-store-software' => ['Kiryana Store Billing Software in Pakistan', 'Bill loose groceries by weight and sealed packs by quantity. Follow a mixed kiryana sale and check the stock left on your shelves.'],
            'shop-invoicing-software' => ['Online Billing Software for Pakistani Shops', 'Create a printable PKR invoice with your shop logo and item prices. See how to bill a custom item and deduct tracked stock.'],
            'inventory-management-software' => ['Online Stock Management for Small Businesses', 'Calculate remaining stock after a sale in kilograms. Learn how to set opening balances, track inventory movements and reconcile a shelf count.'],
            'restaurant-management-software' => ['Restaurant Billing and Menu Stock in Pakistan', 'Track prepared portions, bill different serving sizes and separate delivery charges from food sales with an online restaurant catalog.'],
            'motorcycle-showroom-software' => ['Motorcycle Showroom Inventory Software', 'Track motorcycle stock by engine and chassis number. Match a bike to its invoice and check the remaining balance before handover.'],
            'retail-pos-software' => ['Retail Billing and Stock Control in Pakistan', 'Give sizes and colors separate stock counts, help cashiers find the right product and review retail invoices at the end of the day.'],
            'wholesale-management-software' => ['Wholesale Inventory Software in Pakistan', 'Track wholesale stock by carton, piece or weight. Convert case prices to unit prices and compare weekly sales with dispatch records.'],
            'employee-management-software' => ['Cashier and Employee Permissions for Shops', 'Create staff accounts, let cashiers issue invoices and restrict who can change prices or delete products. Check activity before a shift handover.'],
            default => [$page->title, self::pageDescription($page->body)],
        };
    }

    /**
     * Every indexable public URL with the metadata its view renders before overrides.
     *
     * @return list<array{path: string, title: string, description: string, kind: string, updated: ?string}>
     */
    public static function inventory(bool $forSitemap = false): array
    {
        $items = [];
        foreach (DB::table('pages')->orderBy('slug')->get(['slug', 'title', 'body', 'updated_at']) as $page) {
            [$title, $description] = match ($page->slug) {
                'home' => self::HOME,
                'industries' => self::INDUSTRIES,
                'blog' => self::BLOG,
                'help' => self::HELP,
                'pricing' => [$page->title, self::pricingDescription(SubscriptionPlan::published())],
                default => self::pageMeta($page),
            };
            if ($forSitemap && $page->slug === 'blog' && ! SupportSettings::enabled('sitemap_blog')) {
                continue;
            }
            $items[] = ['path' => PublicSeo::path($page->slug), 'title' => $title, 'description' => $description, 'kind' => 'Page', 'updated' => $page->updated_at];
        }
        if (! $forSitemap || SupportSettings::enabled('sitemap_blog')) {
            foreach (Post::published()->orderByDesc('published_at')->get(['slug', 'title', 'body', 'updated_at']) as $post) {
                $items[] = ['path' => '/blog/'.$post->slug, 'title' => $post->title, 'description' => self::pageDescription($post->body), 'kind' => 'Blog post', 'updated' => $post->updated_at?->toDateTimeString()];
            }
        }
        if (! $forSitemap || SupportSettings::enabled('sitemap_help')) {
            foreach (HelpCategory::orderBy('position')->withCount(['articles' => fn ($q) => $q->published()->where('noindex', false)])->get() as $category) {
                if ($category->articles_count > 0) {
                    $items[] = ['path' => $category->url(), 'title' => $category->name.' · Help Center', 'description' => (string) $category->description, 'kind' => 'Help category', 'updated' => $category->updated_at?->toDateTimeString()];
                }
            }
            foreach (HelpArticle::published()->where('noindex', false)->with('category')->orderBy('position')->get() as $article) {
                $items[] = ['path' => $article->url(), 'title' => $article->metaTitle(), 'description' => $article->metaDescription(), 'kind' => 'Help article', 'updated' => $article->updated_at?->toDateTimeString()];
            }
        }
        if ($forSitemap) {
            $items = array_values(array_filter($items, function ($item) {
                $path = $item['path'];
                $canonical = self::override($path)['canonical'] ?? null;

                return ! self::noindex($path) && (! $canonical || $canonical === $path);
            }));
        }

        return $items;
    }

    /** @return array<string, list<string>> Problems keyed by path. */
    public static function audit(array $items): array
    {
        $problems = [];
        $titles = [];
        $descriptions = [];
        foreach ($items as $item) {
            $override = self::override($item['path']) ?? [];
            $title = $override['title'] ?? null ?: $item['title'];
            $description = $override['description'] ?? null ?: $item['description'];
            $titles[Str::lower($title)][] = $item['path'];
            $descriptions[Str::lower($description)][] = $item['path'];
            $list = [];
            if (trim($description) === '') {
                $list[] = 'Missing meta description';
            } elseif (mb_strlen($description) < 70) {
                $list[] = 'Short meta description';
            } elseif (mb_strlen($description) > 160) {
                $list[] = 'Meta description may be truncated';
            }
            if (mb_strlen($title) > 60) {
                $list[] = 'Title may be truncated';
            }
            if (! empty($override['noindex'])) {
                $list[] = 'Hidden from search engines';
            }
            $problems[$item['path']] = $list;
        }
        foreach ([$titles, $descriptions] as $i => $groups) {
            foreach ($groups as $paths) {
                if (count($paths) > 1) {
                    foreach ($paths as $path) {
                        $problems[$path][] = $i === 0 ? 'Duplicate title' : 'Duplicate meta description';
                    }
                }
            }
        }

        return $problems;
    }
}
