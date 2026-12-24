<?php

namespace App\Http\Controllers;

use App\Models\SeoOverride;
use App\Services\PublicSeo;
use App\Services\SeoMeta;
use App\Services\SupportSettings;
use Illuminate\Http\Request;

// Super admin SEO settings. Values are plain text and never rendered as HTML or script.
class SeoAdminController
{
    private const IMAGE = 'regex:/^(\/[A-Za-z0-9._~\/-]+|https:\/\/[A-Za-z0-9.-]+\/[A-Za-z0-9._~\/%-]*)$/';

    public function index()
    {
        $items = SeoMeta::inventory();
        $problems = SeoMeta::audit($items);

        return view('platform.seo', [
            'items' => $items,
            'problems' => $problems,
            'overrides' => SeoMeta::overrides(),
            'settings' => SupportSettings::all(),
            'issues' => collect($problems)->filter(fn ($list) => collect($list)->contains(fn ($p) => $p !== 'Hidden from search engines'))->count(),
        ]);
    }

    public function edit(Request $request)
    {
        $item = $this->item($request->validate(['path' => 'required|string|max:191'])['path']);

        return view('platform.seo-edit', ['item' => $item, 'override' => SeoOverride::firstWhere('path', $item['path']), 'siteName' => SupportSettings::get('seo_site_name')]);
    }

    public function save(Request $request)
    {
        $item = $this->item($request->validate(['path' => 'required|string|max:191'])['path']);
        $data = $request->validate([
            'title' => 'nullable|string|max:70',
            'description' => 'nullable|string|max:170',
            'og_title' => 'nullable|string|max:95',
            'og_description' => 'nullable|string|max:200',
            'og_image' => ['nullable', 'string', 'max:255', self::IMAGE],
            'canonical' => ['nullable', 'string', 'max:255', 'regex:/^\/[A-Za-z0-9._~\/-]*$/'],
            'noindex' => 'sometimes|boolean',
        ], ['canonical.regex' => 'Use a path on this site, such as /pricing.', 'og_image.regex' => 'Use a path such as /mark.svg or an https image address.']);
        $data['noindex'] = $request->boolean('noindex');
        if ($data['canonical'] ?? null) {
            $paths = array_column(SeoMeta::inventory(), 'path');
            if (! in_array($data['canonical'], $paths, true)) {
                return back()->withErrors(['canonical' => 'Choose an indexable public page as the canonical address.'])->withInput();
            }
        }
        $override = SeoOverride::firstOrNew(['path' => $item['path']]);
        if (! array_filter($data)) {
            if ($override->exists) {
                $override->delete();
            }

            return redirect('/platform/seo')->with('notice', 'Page now uses its default metadata.');
        }
        $override->fill($data)->save();

        return redirect('/platform/seo')->with('notice', 'Search settings saved for '.$item['path'].'.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'seo_site_name' => 'required|string|min:2|max:60',
            'seo_default_description' => 'required|string|min:50|max:170',
            'seo_og_image' => ['nullable', 'string', 'max:255', self::IMAGE],
            'seo_google_verification' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{10,100}$/'],
            'seo_ga_id' => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,16}$/'],
        ], ['seo_google_verification.regex' => 'Paste only the content value of the Google verification meta tag.', 'seo_ga_id.regex' => 'Use a Google Analytics 4 measurement ID such as G-ABC123XYZ.']);
        $data['sitemap_blog'] = $request->boolean('sitemap_blog') ? '1' : '0';
        $data['sitemap_help'] = $request->boolean('sitemap_help') ? '1' : '0';
        SupportSettings::put($data);

        return redirect('/platform/seo')->with('notice', 'Global search settings saved.');
    }

    private function item(string $path): array
    {
        foreach (SeoMeta::inventory() as $item) {
            if ($item['path'] === $path) {
                return $item + ['url' => PublicSeo::url($path)];
            }
        }
        abort(404);
    }
}
