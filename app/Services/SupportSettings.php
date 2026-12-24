<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

// Platform-wide settings for support and SEO. Values are plain text and always escaped on output.
class SupportSettings
{
    public const DEFAULTS = [
        'bot_enabled' => '1',
        'bot_name' => 'Utility Assistant',
        'bot_welcome' => 'Assalam-o-Alaikum! I can answer questions about registration, prices, stock, invoices and the customer khata. Pick a topic or type your question.',
        'bot_fallback' => "I'm sorry, I couldn't find an exact answer to your question. Please contact our support team on WhatsApp for further assistance.",
        'bot_visibility' => 'public',
        'whatsapp_number' => '923088591793',
        'whatsapp_message' => 'Hello, I need some assistance regarding your platform. Could you please help me?',
        'support_hours' => '',
        'seo_site_name' => 'Utility Businesses',
        'seo_default_description' => 'Inventory, invoices and customer khata for shops and small businesses in Pakistan.',
        'seo_og_image' => '',
        'seo_google_verification' => '',
        'seo_ga_id' => '',
        'sitemap_blog' => '1',
        'sitemap_help' => '1',
    ];

    public const VISIBILITY = ['public' => 'Public website only', 'all' => 'Public website and signed-in workspaces', 'workspace' => 'Signed-in workspaces only'];

    public static function all(): array
    {
        // Read once per request. The layout asks for several values on every page.
        if (app()->bound('support.settings')) {
            return app('support.settings');
        }
        try {
            $stored = Cache::rememberForever('site_settings', fn () => DB::table('site_settings')->pluck('value', 'key')->all());
        } catch (QueryException) {
            // Before the migration runs the site keeps working with defaults.
            $stored = [];
        }

        $all = array_replace(self::DEFAULTS, array_intersect_key(array_filter($stored, fn ($v) => $v !== null), self::DEFAULTS));
        app()->instance('support.settings', $all);

        return $all;
    }

    public static function get(string $key): string
    {
        return (string) (self::all()[$key] ?? '');
    }

    public static function enabled(string $key): bool
    {
        return self::get($key) === '1';
    }

    public static function put(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
                DB::table('site_settings')->updateOrInsert(['key' => $key], ['value' => $value === null ? null : (string) $value, 'updated_at' => now(), 'created_at' => now()]);
            }
        });
        Cache::forget('site_settings');
        app()->forgetInstance('support.settings');
    }

    public static function whatsappUrl(): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', self::get('whatsapp_number')).'?text='.rawurlencode(self::get('whatsapp_message'));
    }

    public static function whatsappDisplay(): string
    {
        $digits = preg_replace('/\D/', '', self::get('whatsapp_number'));
        if (preg_match('/^92(3\d{2})(\d{7})$/', $digits, $m)) {
            return '+92 '.$m[1].' '.$m[2];
        }

        return '+'.$digits;
    }

    // Whether the floating assistant appears on this request.
    public static function botVisible(bool $desk): bool
    {
        if (! self::enabled('bot_enabled')) {
            return false;
        }

        return match (self::get('bot_visibility')) {
            'all' => true,
            'workspace' => $desk,
            default => ! $desk,
        };
    }
}
