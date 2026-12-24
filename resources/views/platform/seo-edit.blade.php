<x-layout title="Page search settings"><div class="page">
<x-page-head :title="$item['path']" eyebrow="Search settings · {{ $item['kind'] }}" back="/platform/seo" backLabel="Search and SEO">
<a class="btn soft" href="{{ $item['path'] }}" target="_blank" rel="noopener"><i data-lucide="external-link"></i>View page</a>
</x-page-head>
<form class="editor-layout" method="post" action="/platform/seo/page" data-serp>@csrf
<input type="hidden" name="path" value="{{ $item['path'] }}">
<div class="stack">
<div class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Preview</span><h2>Search result</h2></div></div>
<div class="serp" aria-live="polite"><cite>{{ $item['url'] }}</cite><b data-serp-title>{{ ($override?->title ?: $item['title']).' · '.$siteName }}</b><span data-serp-description>{{ $override?->description ?: $item['description'] }}</span></div>
<p class="hint">An approximation. Search engines may rewrite titles and descriptions.</p>
</div>
<div class="panel stack">
<label>Title <span class="count-hint" data-count-for="title"></span><input name="title" maxlength="70" value="{{ old('title',$override?->title) }}" placeholder="{{ $item['title'] }}" data-serp-source="title" data-default="{{ $item['title'] }}" data-suffix=" · {{ $siteName }}"></label>
<label>Meta description <span class="count-hint" data-count-for="description"></span><textarea name="description" rows="3" maxlength="170" placeholder="{{ $item['description'] }}" data-serp-source="description" data-default="{{ $item['description'] }}">{{ old('description',$override?->description) }}</textarea></label>
<p class="hint">Leave a field empty to use the page’s default shown in grey.</p>
</div>
<div class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Sharing</span><h2>Open Graph</h2></div></div>
<label>Social title<input name="og_title" maxlength="95" value="{{ old('og_title',$override?->og_title) }}" placeholder="Uses the title"></label>
<label>Social description<textarea name="og_description" rows="2" maxlength="200" placeholder="Uses the meta description">{{ old('og_description',$override?->og_description) }}</textarea></label>
<label>Social image<input name="og_image" maxlength="255" value="{{ old('og_image',$override?->og_image) }}" placeholder="/mark.svg or https://…"></label>
</div>
</div>
<aside class="panel stack">
<h2 style="font-size:var(--text-md)">Indexing</h2>
<label>Canonical address <small class="hint">optional, another public page on this site</small><input name="canonical" maxlength="255" value="{{ old('canonical',$override?->canonical) }}" placeholder="{{ $item['path'] }}"></label>
<label class="switch-row"><input type="checkbox" name="noindex" value="1" @checked(old('noindex',$override?->noindex))><span>Hide from search engines<small>Sends noindex and removes the page from the sitemap. Visitors can still open it.</small></span></label>
<div class="form-actions" style="justify-content:stretch;flex-direction:column"><button class="btn full"><i data-lucide="check"></i>Save page settings</button></div>
@if($override)<p class="hint">To restore defaults, clear every field and save.</p>@endif
</aside>
</form>
</div></x-layout>
