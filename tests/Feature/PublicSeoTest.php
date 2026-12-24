<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicSeoTest extends TestCase
{
    private const SITE = 'https://utilityspacetool.online';

    public function test_search_identity_and_linked_khata_guide(): void
    {
        $this->seed();
        $html = $this->get('/?utm_source=search')->assertOk()
            ->assertSee('<title>Utility Businesses · Inventory &amp; Billing Software in Pakistan</title>', false)
            ->assertSee('property="og:url" content="'.self::SITE.'/"', false)
            ->assertSee('href="/business/digital-khata-software"', false)
            ->getContent();
        $graph = json_decode(Str::betweenFirst($html, '<script type="application/ld+json">', '</script>'), true, flags: JSON_THROW_ON_ERROR)['@graph'];
        $this->assertSame('Utility Businesses', $graph[1]['name']);
        $this->assertSame('utilityspacetool.online', $graph[1]['alternateName']);
        $this->assertSame(self::SITE.'/pricing#plan-1', $graph[2]['mainEntity']['offers'][0]['url']);
        $this->get('/business/digital-khata-software')->assertOk()->assertSee('Record udhaar')->assertSee('PKR 1,500')->assertDontSee('does not yet maintain');
    }

    public function test_public_pages_canonical_sitemap_and_private_pages()
    {
        $this->seed();
        $xml = $this->get('/sitemap.xml')->assertOk()->assertDontSee('127.0.0.1')->assertDontSee('/register')->assertDontSee('/workspace')->assertDontSee('/login')->getContent();
        $links = array_map(fn ($entry) => (string) $entry->loc, iterator_to_array(simplexml_load_string($xml)->url, false));
        $this->assertGreaterThanOrEqual(29, count($links));
        $this->assertSame($links, array_unique($links));
        $this->assertContains(self::SITE.'/business/kiryana-store-software', $links);
        $this->assertContains(self::SITE.'/business/shop-invoicing-software', $links);
        $this->assertStringContainsString(self::SITE.'/sitemap.xml', file_get_contents(public_path('robots.txt')));
        $titles = [];
        foreach ($links as $url) {
            $this->assertStringStartsWith(self::SITE.'/', $url);
            $html = $this->get(substr($url, strlen(self::SITE)))->assertOk()->assertSee('rel="canonical" href="'.$url.'"', false)->assertDontSee('noindex')->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), $url);
            $titles[] = Str::betweenFirst($html, '<title>', '</title>');
            $graph = json_decode(Str::betweenFirst($html, '<script type="application/ld+json">', '</script>'), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($url, $graph['@graph'][2]['url']);
            $this->assertNotEmpty($graph['@graph'][2]['description']);
        }
        $this->assertSame($titles, array_unique($titles));
        $this->get('/home')->assertStatus(301)->assertRedirect('/');
        $this->get('/pharmacy-management-software')->assertRedirect('/business/pharmacy-management-software');
        $this->get('/industries?find=Grocery')->assertSee('rel="canonical" href="'.self::SITE.'/industries"', false);
        foreach (['/login', '/register', '/forgot-password'] as $url) {
            $this->get($url)->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertDontSee('rel="canonical"', false);
        }
    }

    public function test_subscription_prices_and_savings_match_published_offers()
    {
        $this->seed();
        $this->assertSame([1 => 100000, 6 => 500000, 12 => 800000], SubscriptionPlan::orderBy('months')->pluck('price_minor', 'months')->all());
        foreach (['/', '/pricing'] as $url) {
            $this->get($url)->assertOk()->assertSee('PKR 1,000')->assertSee('PKR 5,000')->assertSee('PKR 8,000')->assertSee('Save PKR 4,000')->assertDontSee('Paid plans are not');
        }
        $html = $this->get('/pricing')->getContent();
        $graph = json_decode(Str::betweenFirst($html, '<script type="application/ld+json">', '</script>'), true, flags: JSON_THROW_ON_ERROR);
        $offers = $graph['@graph'][2]['mainEntity']['offers'];
        $this->assertSame(['1000.00', '5000.00', '8000.00'], array_column($offers, 'price'));
        $this->assertSame(['PKR', 'PKR', 'PKR'], array_column($offers, 'priceCurrency'));
        $this->get('/contact?plan=6')->assertSee('Six months plan at PKR 5,000');
        $plan = SubscriptionPlan::whereMonths(12)->firstOrFail();
        $plan->active = false;
        $plan->save();
        $this->get('/pricing')->assertDontSee('8,000')->assertDontSee('8000.00');
    }

    public function test_blog_pagination_published_schema_and_safe_json()
    {
        $this->seed();
        foreach (range(1, 8) as $i) {
            $post = new Post;
            $post->slug = "example-$i";
            $post->title = "Example $i";
            $post->body = '</script><script>bad()</script>';
            $post->category = 'Inventory';
            $post->published_at = now()->subDay();
            $post->save();
        }
        $this->get('/blog?page=2')->assertOk()->assertSee('rel="canonical" href="'.self::SITE.'/blog?page=2"', false);
        $this->get('/blog?page=99')->assertNotFound();
        $this->get('/blog/example-1')->assertOk()->assertSee('"@type":"Article"', false)->assertDontSee('<script>bad()', false);
    }
}
