<x-layout :title="\App\Services\SeoMeta::INDUSTRIES[0]" :description="\App\Services\SeoMeta::INDUSTRIES[1]">
<section class="page-intro"><div class="wrap intro-split">
<div class="stack" style="gap:18px">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><span>Industries</span></nav>
<span class="eyebrow">Industry directory</span><h1 class="page-heading">Find your <em class="mark">industry.</em></h1>
<p class="lead">Explore {{count(config('business.industries'))}} business categories. Pick one to start registration, then choose your own product fields.</p>
<label class="search"><i data-lucide="search"></i><input aria-label="Search industries" id="find" type="search" placeholder="Search retail, pharmacy, services…" value="{{is_string(request('find'))?request('find'):''}}"><kbd>{{count(config('business.industries'))}} trades</kbd></label>
</div>
<div class="tile" style="box-shadow:var(--shadow-3)" data-tilt><span class="eyebrow">Catalog examples</span><h3>Different trades, different columns.</h3><p>{{$intro}}</p>@include('field-demo')</div>
</div></section>
<section class="section tight"><div class="wrap">
<div class="section-head row"><div><span class="eyebrow">Business categories</span><h2>Choose your business</h2></div><a class="link" href="/register?industry=Custom">Not listed? Start with a custom business <i data-lucide="arrow-up-right"></i></a></div>
<div class="directory-grid">
@foreach(config('business.industries') as $name)
<a class="industry" href="/register?industry={{urlencode($name)}}"><x-industry-icon :name="$name"/><b>{{$name}}</b><i data-lucide="arrow-up-right"></i></a>
@endforeach</div>
<div hidden id="empty"><x-empty icon="search" title="No matching category">You can still <a class="link" href="/register?industry=Custom">start with a custom business</a>.</x-empty></div>
</div></section>
<section class="section tight"><div class="wrap">
<div class="section-head" data-reveal><span class="eyebrow">Field guides</span><h2>Practical guides by trade</h2></div>
@include('guides')
</div></section>
</x-layout>
