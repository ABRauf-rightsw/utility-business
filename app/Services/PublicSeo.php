<?php

namespace App\Services;

class PublicSeo
{
    public const ORIGIN = 'https://utilityspacetool.online';

    public static function url(string $path): string
    {
        return self::ORIGIN.'/'.ltrim($path, '/');
    }

    public static function path(string $slug): string
    {
        return match (true) {
            $slug === 'home' => '/',
            str_ends_with($slug, '-software') => '/business/'.$slug,
            default => '/'.$slug,
        };
    }

    public static function canonical(): string
    {
        if ($path = SeoMeta::override()['canonical'] ?? null) {
            return self::url($path);
        }
        $page = request()->is('blog') ? request()->integer('page') : 1;

        return self::url(request()->path()).($page > 1 ? '?page='.$page : '');
    }

    public static function analyticsId(): ?string
    {
        $id = SupportSettings::get('seo_ga_id');

        return preg_match('/^G-[A-Z0-9]{4,16}$/', $id) ? $id : null;
    }

    public static function privatePage(): bool
    {
        return request()->is('workspace', 'workspace/*', 'dashboard', 'platform', 'platform/*', 'register', 'login', 'forgot-password', 'reset-password/*', 'verify-email', 'verify-email/*', 'confirm-password');
    }

    public static function graph(string $title, string $description, array $offers = [], ?array $article = null, array $crumbs = [], array $extra = []): array
    {
        $url = self::canonical();
        $site = self::url('/');
        $org = ['@type' => 'Organization', '@id' => $site.'#publisher', 'name' => SupportSettings::get('seo_site_name'), 'url' => $site, 'logo' => self::url('/mark.svg'), 'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'telephone' => '+'.preg_replace('/\D/', '', SupportSettings::get('whatsapp_number')), 'areaServed' => 'PK', 'url' => self::url('/contact')]];
        $website = ['@type' => 'WebSite', '@id' => $site.'#website', 'name' => $org['name'], 'alternateName' => parse_url($site, PHP_URL_HOST), 'url' => $site, 'publisher' => ['@id' => $org['@id']]];
        $page = ['@type' => $article ? 'Article' : 'WebPage', 'name' => $title, 'description' => $description, 'url' => $url, 'inLanguage' => 'en-PK', 'isPartOf' => ['@id' => $website['@id']], 'publisher' => ['@id' => $org['@id']]] + ($article ?? []);
        if ($offers) {
            $page['mainEntity'] = ['@type' => 'WebApplication', 'name' => $org['name'], 'url' => $site, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web browser', 'offers' => $offers];
        }
        $nodes = [$org, $website, $page];
        $trail = $crumbs;
        if ($site !== $url) {
            $crumbs = ['Home' => $site];
            if ($article && request()->is('blog/*')) {
                $crumbs['Blog'] = self::url('/blog');
            }
            if (request()->is('business/*')) {
                $crumbs['Industries'] = self::url('/industries');
            }
            foreach ($trail as $name => $path) {
                $crumbs[$name] = self::url($path);
            }
            $crumbs[$title] = $url;
            $items = [];
            foreach ($crumbs as $name => $item) {
                $items[] = ['@type' => 'ListItem', 'position' => count($items) + 1, 'name' => (string) $name, 'item' => $item];
            }
            $nodes[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
        }

        return ['@context' => 'https://schema.org', '@graph' => [...$nodes, ...$extra]];
    }
}
