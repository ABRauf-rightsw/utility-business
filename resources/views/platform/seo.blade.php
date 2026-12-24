<x-layout title="Search and SEO"><div class="page">
<section class="page-hero"><div><span class="eyebrow">Super Admin · Search</span><h1>Search and SEO</h1><p>{{ count($items) }} public pages · {{ $issues }} with metadata to review · {{ count($overrides) }} with custom settings</p></div>
<div class="actions"><a class="btn soft" href="/sitemap.xml" target="_blank" rel="noopener"><i data-lucide="list-ordered"></i>Sitemap</a><a class="btn soft" href="/robots.txt" target="_blank" rel="noopener"><i data-lucide="file-text"></i>robots.txt</a></div></section>

<div class="admin-grid">
<form class="panel stack" method="post" action="/platform/seo/settings">@csrf
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Site-wide</span><h2>Global settings</h2></div></div>
<label>Site name <small class="hint">added after every page title</small><input name="seo_site_name" required maxlength="60" value="{{ old('seo_site_name',$settings['seo_site_name']) }}"></label>
<label>Default description <small class="hint">50 to 170 characters, used for pages without their own</small><textarea name="seo_default_description" rows="2" required minlength="50" maxlength="170">{{ old('seo_default_description',$settings['seo_default_description']) }}</textarea></label>
<label>Default social image <small class="hint">optional, a path such as /mark.svg or an https address</small><input name="seo_og_image" maxlength="255" value="{{ old('seo_og_image',$settings['seo_og_image']) }}"></label>
<label>Google Search Console verification <small class="hint">only the content value of the HTML tag</small><input name="seo_google_verification" maxlength="100" value="{{ old('seo_google_verification',$settings['seo_google_verification']) }}" placeholder="abc123XYZ…"></label>
<label>Google Analytics 4 measurement ID <small class="hint">optional · off when empty</small><input name="seo_ga_id" maxlength="20" value="{{ old('seo_ga_id',$settings['seo_ga_id']) }}" placeholder="G-XXXXXXXXXX"></label>
<p class="notice warn"><i data-lucide="triangle-alert"></i>Analytics sets cookies on public pages. Update the privacy and cookie policies before adding a measurement ID. It never loads on signed-in or private pages.</p>
<fieldset class="stack-tight" style="border:0;padding:0;margin:0"><legend class="eyebrow" style="margin-bottom:6px">Sitemap</legend>
<label class="switch-row"><input type="checkbox" name="sitemap_blog" value="1" @checked($settings['sitemap_blog']==='1')><span>Include the blog and published posts</span></label>
<label class="switch-row"><input type="checkbox" name="sitemap_help" value="1" @checked($settings['sitemap_help']==='1')><span>Include Help Center categories and articles</span></label>
</fieldset>
<div class="form-actions"><button class="btn"><i data-lucide="check"></i>Save global settings</button></div>
</form>
<section class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Built in</span><h2>Technical checklist</h2></div></div>
<ul class="stack-tight" style="list-style:none;padding:0">
@foreach(['Unique canonical address on every public page','XML sitemap with last-modified dates at /sitemap.xml','robots.txt blocks the console, workspaces and support endpoints','Signed-in and account pages send noindex and are protected by login','Organization, WebSite, WebPage, Article, BreadcrumbList and FAQPage structured data','Custom 404 page with a search box','No ads.txt and no advertising scripts until an AdSense account is approved'] as $line)
<li style="display:flex;gap:8px;align-items:flex-start;font-size:var(--text-sm)"><i data-lucide="circle-check" style="width:16px;height:16px;color:var(--success);flex:none;margin-top:3px"></i>{{ $line }}</li>
@endforeach
</ul>
<p class="hint">Search engines decide what to index and rank. These settings improve eligibility, not placement.</p>
</section>
</div>

<section class="panel sheet">
<div class="sheet-head"><div><h2 style="font-size:var(--text-md)">Page metadata</h2><p>Titles show before “· {{ $settings['seo_site_name'] }}”. Aim for titles under 60 characters and descriptions of 70 to 160.</p></div></div>
<div class="scroll"><table>
<thead><tr><th>Page</th><th>Title</th><th>Checks</th><th><span class="sr-only">Edit</span></th></tr></thead>
<tbody>
@foreach($items as $item)
@php($o=$overrides[$item['path']] ?? null)
<tr>
<td style="white-space:normal;overflow-wrap:anywhere;max-width:240px"><b style="display:block">{{ $item['path'] }}</b><small class="hint">{{ $item['kind'] }}</small></td>
<td style="white-space:normal;min-width:180px">{{ $o['title'] ?? null ?: $item['title'] }}@if($o)<span class="pill" data-tone="brand" style="margin-left:6px">Custom</span>@endif</td>
<td style="white-space:normal">@if($problems[$item['path']])<div class="issue-list">@foreach(array_unique($problems[$item['path']]) as $problem)<x-status :value="$problem" :tone="str_starts_with($problem,'Duplicate')||str_starts_with($problem,'Missing')?'danger':'warning'"/>@endforeach</div>@else<x-status value="Good" tone="success"/>@endif</td>
<td><a class="btn soft sm" href="/platform/seo/page?path={{ urlencode($item['path']) }}"><i data-lucide="pencil"></i>Edit</a></td>
</tr>
@endforeach
</tbody></table></div>
</section>
</div></x-layout>
