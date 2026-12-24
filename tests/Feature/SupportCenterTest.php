<?php

namespace Tests\Feature;

use App\Models\BotEvent;
use App\Models\HelpArticle;
use App\Models\User;
use App\Services\SupportSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SupportCenterTest extends TestCase
{
    private const FALLBACK = "I'm sorry, I couldn't find an exact answer to your question. Please contact our support team on WhatsApp for further assistance.";

    private const WHATSAPP = 'https://wa.me/923088591793?text=Hello%2C%20I%20need%20some%20assistance%20regarding%20your%20platform.%20Could%20you%20please%20help%20me%3F';

    private function owner(string $business): User
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => $business, 'city' => 'Lahore', 'phone' => '00000000000', 'industry' => 'Retail', 'status' => 'active', 'expires_at' => now()->addDay()]);
        DB::table('memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => 'owner']);

        return $user;
    }

    private function super(): User
    {
        return User::factory()->create(['platform_role' => 'super']);
    }

    public static function questions(): array
    {
        return [
            'exact title' => ['How do I reset my password?', 'reset-password'],
            'typo' => ['forgot my pasword', 'reset-password'],
            'synonym' => ['how to make a bill', 'create-invoice'],
            'roman urdu' => ['invoice kaise banaye', 'create-invoice'],
            'prices' => ['what is the price', 'subscription-plans'],
            'free' => ['is it free', 'free-plan'],
            'khata' => ['udhaar customers ka hisab', 'manage-customers'],
            'staff' => ['add a cashier with limited access', 'employees-permissions'],
            'mobile' => ['can I use it on my android phone', 'mobile-devices'],
            'register' => ['how do i sign up my shop', 'business-registration'],
            'stock' => ['how does inventory tracking work', 'track-stock'],
            'support' => ['how can i talk to a human', 'contact-support'],
            'security' => ['is my data safe', 'data-security'],
            'renewal' => ['how to renew my subscription', 'upgrade-subscription'],
        ];
    }

    #[DataProvider('questions')]
    public function test_assistant_matches_titles_variations_typos_and_roman_urdu(string $question, string $slug)
    {
        $this->seed();
        $article = HelpArticle::where('slug', $slug)->firstOrFail();
        $this->postJson('/support/ask', ['q' => $question])->assertOk()
            ->assertJson(['answered' => true, 'title' => $article->title, 'url' => $article->url()])
            ->assertJsonMissing(['answer' => '{plans}']);
    }

    public function test_unknown_questions_use_the_exact_fallback_with_whatsapp()
    {
        $this->postJson('/support/ask', ['q' => 'What will the weather be in Murree tomorrow?'])->assertOk()
            ->assertExactJson(['answered' => false, 'answer' => self::FALLBACK, 'whatsapp' => '/support/whatsapp?from=fallback', 'related' => []]);
        $this->assertDatabaseHas('bot_events', ['kind' => 'question', 'answered' => false]);
        $this->postJson('/support/ask', ['q' => 'Assalam o alaikum'])->assertJson(['answered' => true])->assertJsonMissing(['answer' => self::FALLBACK]);
        $this->postJson('/support/ask', ['q' => 'Delete my account and all records'])->assertJson(['answered' => false]);
        $this->assertSame(2, BotEvent::count());
        $this->get('/support/whatsapp?from=fallback')->assertRedirect(self::WHATSAPP)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertDatabaseHas('bot_events', ['kind' => 'whatsapp', 'source' => 'fallback']);
        $this->get('/support/whatsapp?from=<script>')->assertRedirect(self::WHATSAPP);
        $this->assertDatabaseHas('bot_events', ['kind' => 'whatsapp', 'source' => 'other']);
    }

    public function test_plans_answer_uses_live_prices_and_suggestions_resolve_by_id()
    {
        $this->seed();
        $plans = HelpArticle::where('slug', 'subscription-plans')->firstOrFail();
        $answer = $this->postJson('/support/ask', ['id' => $plans->id])->assertOk()->assertJson(['answered' => true])->json('answer');
        $this->assertStringContainsString('Monthly PKR 1,000', $answer);
        $this->assertStringNotContainsString('{plans}', $answer);
        $config = $this->getJson('/support/bot')->assertOk()->assertJson(['name' => 'Utility Assistant', 'whatsapp' => '/support/whatsapp?from=bot'])->json();
        $this->assertNotEmpty($config['suggested']);
        $this->assertNotEmpty($config['topics']);
        $this->postJson('/support/ask', ['id' => 999999])->assertNotFound();
    }

    public function test_questions_are_redacted_and_stored_without_identity()
    {
        $this->actingAs($this->owner('Private Mart'))->postJson('/support/ask', ['q' => 'My email is owner@example.org, phone 0300 1234567, password: hunter22 help me login'])->assertOk();
        $stored = BotEvent::firstOrFail();
        $this->assertStringContainsString('[email]', $stored->question);
        $this->assertStringContainsString('[number]', $stored->question);
        $this->assertStringContainsString('password [hidden]', $stored->question);
        foreach (['owner@example.org', '1234567', 'hunter22'] as $secret) {
            $this->assertStringNotContainsString($secret, $stored->question.$stored->normalized);
        }
        $this->assertSame([], array_intersect(Schema::getColumnListing('bot_events'), ['ip', 'ip_address', 'user_id', 'tenant_id', 'session_id', 'user_agent']));
    }

    public function test_assistant_never_reads_business_records_for_any_tenant()
    {
        $first = $this->owner('Saffron Traders');
        $this->actingAs($first)->post('/workspace/1/catalog', ['name' => 'Zafrani Basmati Secret', 'sku' => 'S-1'])->assertSessionHasNoErrors();
        $second = $this->owner('Other Shop');
        foreach ([$first, $second] as $user) {
            $this->actingAs($user)->postJson('/support/ask', ['q' => 'Zafrani Basmati Secret stock'])->assertOk()
                ->assertDontSee('Zafrani')->assertDontSee('Saffron Traders')->assertDontSee('Other Shop');
        }
        auth()->logout();
        $this->getJson('/support/bot')->assertOk()->assertDontSee('Zafrani')->assertDontSee('Saffron Traders');
        $this->get('/help?q=Zafrani')->assertOk()->assertDontSee('Zafrani Basmati')->assertSee('No matching answers');
    }

    public function test_unpublished_and_assistant_disabled_articles_are_hidden()
    {
        $article = HelpArticle::where('slug', 'reset-password')->firstOrFail();
        $url = $article->url();
        $article->published_at = null;
        $article->save();
        $this->postJson('/support/ask', ['q' => 'How do I reset my password?'])->assertJsonMissing(['title' => 'How do I reset my password?']);
        $this->get($url)->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('reset-password');

        $article->published_at = now();
        $article->in_bot = false;
        $article->save();
        $this->get($url)->assertOk();
        $this->postJson('/support/ask', ['q' => 'How do I reset my password?'])->assertJsonMissing(['title' => 'How do I reset my password?']);
    }

    public function test_disabling_the_assistant_hides_launcher_and_endpoints()
    {
        $this->seed();
        $this->get('/')->assertOk()->assertSee('data-support-bot', false)->assertSee('name="csrf-token"', false);
        SupportSettings::put(['bot_enabled' => '0']);
        $this->get('/')->assertOk()->assertDontSee('data-support-bot', false);
        $this->getJson('/support/bot')->assertNotFound();
        $this->postJson('/support/ask', ['q' => 'price'])->assertNotFound();
        SupportSettings::put(['bot_enabled' => '1', 'bot_visibility' => 'workspace']);
        $this->get('/')->assertDontSee('data-support-bot', false);
        $this->actingAs($this->owner('Visible Shop'))->get('/workspace/1')->assertOk()->assertSee('data-support-bot', false);
    }

    public function test_input_is_validated_and_rate_limited()
    {
        $this->postJson('/support/ask', ['q' => str_repeat('a', 301)])->assertUnprocessable();
        $this->postJson('/support/ask', [])->assertUnprocessable();
        $this->postJson('/support/ask', ['q' => 'price', 'website' => 'spam'])->assertUnprocessable();
        $this->postJson('/support/ask', ['q' => ['array']])->assertUnprocessable();
        $this->postJson('/support/ask', ['q' => '<img src=x onerror=alert(1)>'])->assertOk()->assertJson(['answered' => false]);
        $this->assertStringNotContainsString('<img', BotEvent::latest('id')->value('question'));
        for ($i = 0; $i < 15; $i++) {
            $this->postJson('/support/ask', ['q' => 'price'])->assertOk();
        }
        $this->postJson('/support/ask', ['q' => 'price'])->assertStatus(429);
    }

    public function test_support_administration_is_super_admin_only()
    {
        $pages = ['/platform/support', '/platform/support/articles', '/platform/support/articles/new', '/platform/support/articles/1', '/platform/seo', '/platform/seo/page?path=/pricing'];
        foreach ($pages as $page) {
            $this->get($page)->assertRedirect('/login');
        }
        $reviewer = User::factory()->create(['platform_role' => 'reviewer']);
        foreach ([$this->owner('Owner Shop'), $reviewer] as $user) {
            foreach ($pages as $page) {
                $this->actingAs($user)->get($page)->assertForbidden();
            }
            $this->actingAs($user)->post('/platform/support/settings', ['bot_name' => 'Hijack'])->assertForbidden();
            $this->actingAs($user)->post('/platform/seo/settings', ['seo_site_name' => 'Hijack'])->assertForbidden();
            $this->actingAs($user)->delete('/platform/support/articles/1')->assertForbidden();
        }
        $this->assertDatabaseHas('help_articles', ['id' => 1]);
        $this->seed();
        $super = $this->super();
        foreach ($pages as $page) {
            $this->actingAs($super)->get($page)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }
    }

    public function test_super_admin_configures_whatsapp_and_answers_unanswered_questions()
    {
        $super = $this->super();
        $settings = ['bot_enabled' => '1', 'bot_name' => 'Dukan Helper', 'bot_welcome' => 'Welcome', 'bot_fallback' => 'Please ask on WhatsApp.', 'bot_visibility' => 'all', 'whatsapp_number' => '+92 300 1112223', 'whatsapp_message' => 'Salam & help?'];
        $this->actingAs($super)->post('/platform/support/settings', ['whatsapp_number' => 'call me'] + $settings)->assertSessionHasErrors('whatsapp_number');
        $this->actingAs($super)->post('/platform/support/settings', ['whatsapp_number' => '0300 1112223'] + $settings)->assertSessionHasErrors('whatsapp_number');
        $this->actingAs($super)->post('/platform/support/settings', ['bot_visibility' => 'everywhere'] + $settings)->assertSessionHasErrors('bot_visibility');
        $this->actingAs($super)->post('/platform/support/settings', $settings)->assertRedirect('/platform/support');
        $this->get('/support/whatsapp?from=panel')->assertRedirect('https://wa.me/923001112223?text=Salam%20%26%20help%3F');
        $this->getJson('/support/bot')->assertJson(['name' => 'Dukan Helper', 'welcome' => 'Welcome']);

        auth()->logout();
        $this->postJson('/support/ask', ['q' => 'Does it connect to FBR POS?'])->assertJson(['answered' => false, 'answer' => 'Please ask on WhatsApp.']);
        $this->postJson('/support/ask', ['q' => 'does it connect to FBR POS'])->assertJson(['answered' => false]);
        $normalized = BotEvent::where('kind', 'question')->where('answered', false)->value('normalized');
        $this->actingAs($super)->get('/platform/support')->assertOk()->assertSee('connect to FBR POS')->assertSee('Asked 2 times');
        $this->get('/platform/support/articles/new?'.http_build_query(['question' => 'Does it connect to FBR POS?', 'resolve' => $normalized]))->assertOk()->assertSee('Visitors asked');
        $this->post('/platform/support/articles/new', [
            'help_category_id' => 1, 'title' => 'Does it connect to FBR?', 'answer' => 'No. FBR integration is not available.',
            'body' => "## Details\n<script>alert(1)</script>\n[bad](javascript:alert(1)) and [pricing](/pricing)",
            'variations' => "does it connect to fbr pos\nfbr integration", 'keywords' => 'fbr, tax', 'status' => 'published', 'in_bot' => '1', 'resolve' => $normalized,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(0, BotEvent::where('kind', 'question')->where('answered', false)->whereNull('resolved_at')->count());
        $this->get('/platform/support')->assertDontSee('Asked 2 times');

        auth()->logout();
        $this->postJson('/support/ask', ['q' => 'Does it connect to FBR POS?'])->assertJson(['answered' => true, 'title' => 'Does it connect to FBR?']);
        $page = $this->get('/help/getting-started/does-it-connect-to-fbr')->assertOk();
        $page->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('javascript:', false)->assertSee('&lt;script&gt;', false)->assertSee('<h2>Details</h2>', false)->assertSee('href="/pricing"', false);

        $article = HelpArticle::where('slug', 'does-it-connect-to-fbr')->firstOrFail();
        $this->actingAs($super)->delete('/platform/support/articles/'.$article->id)->assertRedirect('/platform/support/articles');
        $this->assertModelMissing($article);
    }

    public function test_categories_can_be_managed_but_not_emptied_by_deletion()
    {
        $super = $this->super();
        $this->actingAs($super)->post('/platform/support/categories', ['name' => 'Printing', 'icon' => 'receipt', 'position' => 9])->assertRedirect();
        $this->assertDatabaseHas('help_categories', ['slug' => 'printing', 'name' => 'Printing']);
        $this->post('/platform/support/categories', ['name' => 'Bad', 'icon' => 'skull'])->assertSessionHasErrors('icon');
        $this->post('/platform/support/categories', ['name' => 'Account', 'slug' => 'account', 'icon' => 'receipt'])->assertSessionHasErrors('slug');
        $this->delete('/platform/support/categories/1')->assertSessionHasErrors('category');
        $this->assertDatabaseHas('help_categories', ['id' => 1]);
        $id = DB::table('help_categories')->where('slug', 'printing')->value('id');
        $this->delete('/platform/support/categories/'.$id)->assertRedirect();
        $this->assertDatabaseMissing('help_categories', ['slug' => 'printing']);
    }

    public function test_help_center_pages_search_structured_data_and_404()
    {
        $this->seed();
        $this->get('/help')->assertOk()->assertSee('How can we help you today?')->assertSee('Account and sign-in')->assertSee('/support/whatsapp?from=help', false);
        $this->get('/help?q=password')->assertOk()->assertSee('How do I reset my password?')->assertHeader('X-Robots-Tag', 'noindex, follow')->assertSee('<link rel="canonical" href="https://utilityspacetool.online/help">', false);
        $this->get('/help?q='.str_repeat('x', 121))->assertRedirect();
        $article = $this->get('/help/account/reset-password')->assertOk()->assertSee('How do I reset my password?');
        preg_match('/<script type="application\/ld\+json">(.+?)<\/script>/s', $article->getContent(), $json);
        $graph = json_decode($json[1], true)['@graph'];
        $this->assertSame('Article', $graph[2]['@type']);
        $this->assertSame(['Home', 'Help Center', 'Account and sign-in', 'How do I reset my password?'], array_column($graph[3]['itemListElement'], 'name'));
        $this->get('/help/billing/reset-password')->assertRedirect('/help/account/reset-password')->assertStatus(301);
        $this->get('/help/account/missing')->assertNotFound();

        $faq = $this->get('/faq')->assertOk()->assertSee('"@type":"FAQPage"', false)->assertSee('/support/whatsapp?from=faq', false);
        $this->assertSame(1, substr_count($faq->getContent(), '<h1'));
        $this->get('/contact')->assertOk()->assertSee('/support/whatsapp?from=contact', false)->assertSee('+92 308 8591793');
        foreach (['/privacy', '/cookies', '/disclaimer', '/terms', '/about'] as $policy) {
            $this->get($policy)->assertOk();
        }
        $this->get('/cookies')->assertSee('support-chat');
        $this->get('/')->assertSee('/support/whatsapp?from=footer', false)->assertSee('href="/cookies"', false)->assertSee('href="/disclaimer"', false);

        $missing = $this->get('/no-such-page-here')->assertNotFound()->assertSee('We could not find that page.')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->assertSame(1, substr_count($missing->getContent(), '<h1'));
        $this->get('/several/levels/missing')->assertNotFound()->assertSee('We could not find that page.');
        $this->assertStringContainsString('Disallow: /support/', file_get_contents(public_path('robots.txt')));
    }

    public function test_seo_overrides_settings_and_validation()
    {
        $this->seed();
        $super = $this->super();
        $this->actingAs($super)->post('/platform/seo/page', ['path' => '/pricing', 'title' => 'Shop software prices in Pakistan', 'description' => 'Compare monthly, six-month and annual plans for inventory and invoice software in Pakistan.', 'og_image' => '/mark.svg'])->assertRedirect('/platform/seo');
        $this->post('/platform/seo/page', ['path' => '/about', 'noindex' => '1'])->assertRedirect('/platform/seo');
        $this->post('/platform/seo/page', ['path' => '/features', 'canonical' => '/pricing'])->assertRedirect('/platform/seo');
        $this->post('/platform/seo/page', ['path' => '/features', 'canonical' => 'https://evil.example/x'])->assertSessionHasErrors('canonical');
        $this->post('/platform/seo/page', ['path' => '/features', 'canonical' => '/platform'])->assertSessionHasErrors('canonical');
        $this->post('/platform/seo/page', ['path' => '/features', 'og_image' => 'javascript:alert(1)'])->assertSessionHasErrors('og_image');
        $this->post('/platform/seo/page', ['path' => '/platform', 'title' => 'x'])->assertNotFound();
        $this->post('/platform/seo/page', ['path' => '/pricing', 'title' => str_repeat('t', 71)])->assertSessionHasErrors('title');

        auth()->logout();
        $this->get('/pricing')->assertSee('<title>Shop software prices in Pakistan · Utility Businesses</title>', false)->assertSee('content="https://utilityspacetool.online/mark.svg"', false);
        $this->get('/about')->assertHeader('X-Robots-Tag', 'noindex, follow')->assertSee('<meta name="robots" content="noindex, follow">', false);
        $this->get('/features')->assertSee('<link rel="canonical" href="https://utilityspacetool.online/pricing">', false);
        $this->get('/sitemap.xml')->assertDontSee('online/about<', false)->assertDontSee('online/features<', false)->assertSee('online/pricing<', false);

        $this->actingAs($super)->get('/platform/seo')->assertOk()->assertSee('Hidden from search engines')->assertSee('Shop software prices in Pakistan');
        $global = ['seo_site_name' => 'Utility Businesses', 'seo_default_description' => 'Inventory, invoices and customer khata for shops and small businesses in Pakistan.'];
        $this->post('/platform/seo/settings', ['seo_google_verification' => '"><script>'] + $global)->assertSessionHasErrors('seo_google_verification');
        $this->post('/platform/seo/settings', ['seo_ga_id' => 'UA-123'] + $global)->assertSessionHasErrors('seo_ga_id');
        $this->post('/platform/seo/settings', ['seo_google_verification' => 'abcDEF123_-xyz', 'seo_ga_id' => 'G-ABC123XYZ', 'sitemap_help' => '1'] + $global)->assertRedirect('/platform/seo');
        $this->get('/sitemap.xml')->assertDontSee('/blog/')->assertSee('/help/account', false);

        $home = $this->get('/dashboard');
        $home->assertDontSee('googletagmanager');
        auth()->logout();
        $home = $this->get('/')->assertSee('<meta name="google-site-verification" content="abcDEF123_-xyz">', false)->assertSee('gtag/js?id=G-ABC123XYZ', false);
        $this->assertStringContainsString('https://www.googletagmanager.com', $home->headers->get('Content-Security-Policy'));
        $this->get('/login')->assertDontSee('googletagmanager')->assertDontSee('google-site-verification');
    }

    public function test_advertising_stays_inactive_until_configured()
    {
        $this->assertFileDoesNotExist(public_path('ads.txt'));
        $this->assertSame('', trim(Blade::render('<x-ad-slot unit="1234567890"/>')));
        config(['ads.enabled' => true, 'ads.client' => 'ca-pub-0000']);
        $this->assertSame('', trim(Blade::render('<x-ad-slot unit="1234567890"/>')));
        config(['ads.client' => 'ca-pub-1234567890123456']);
        $this->assertStringContainsString('data-ad-slot="1234567890"', Blade::render('<x-ad-slot unit="1234567890"/>'));
        $this->seed();
        $this->get('/')->assertDontSee('adsbygoogle')->assertDontSee('ca-pub-');
    }

    public function test_old_assistant_records_are_pruned()
    {
        $event = function (int $daysAgo) {
            $event = new BotEvent;
            $event->kind = 'question';
            $event->question = 'stored question';
            $event->answered = false;
            $event->source = 'typed';
            $event->created_at = now()->subDays($daysAgo);
            $event->save();

            return $event;
        };
        $old = $event(BotEvent::RETENTION_DAYS + 1);
        $recent = $event(1);
        $this->artisan('model:prune', ['--model' => [BotEvent::class]])->assertSuccessful();
        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
