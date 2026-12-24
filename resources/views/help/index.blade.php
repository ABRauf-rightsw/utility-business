<x-layout :title="\App\Services\SeoMeta::HELP[0]" :description="\App\Services\SeoMeta::HELP[1]" :noindex="$term!==''">
<section class="help-hero" data-dark><div class="wrap stack" style="gap:20px">
<ol class="crumbs-public" aria-label="Breadcrumb"><li><a href="/">Home</a></li><li><span aria-current="page">Help Center</span></li></ol>
<span class="eyebrow">Help Center</span>
<h1>How can we help you today?</h1>
<p>{{ $intro ?: 'Answers about registration, products, stock, invoices, the customer khata and subscriptions.' }}</p>
<form class="help-search" role="search" action="/help" method="get">
<label class="sr-only" for="help-q">Search the Help Center</label>
<input id="help-q" name="q" type="search" value="{{ $term }}" maxlength="120" placeholder="Search, for example: reset password" autocomplete="off">
<button class="btn accent"><i data-lucide="search"></i><span>Search</span></button>
</form>
@if($faqs->isNotEmpty())
<div class="help-popular"><span>Popular:</span>@foreach($faqs->take(4) as $faq)<a href="{{ $faq->url() }}">{{ $faq->title }}</a>@endforeach</div>
@endif
</div></section>

@if($results!==null)
<section class="help-section" aria-labelledby="results-title"><div class="wrap stack" style="gap:20px">
<div class="section-head" style="margin-bottom:0"><span class="eyebrow">Search results</span><h2 id="results-title" style="font-size:var(--text-2xl)">{{ $results->count() }} {{ Str::plural('answer',$results->count()) }} for “{{ $term }}”</h2></div>
@if($results->isEmpty())
<x-empty icon="search-x" title="No matching answers">Try fewer or different words, browse the topics below or contact our support team on WhatsApp.</x-empty>
<div><a class="btn wa-btn" href="/support/whatsapp?from=help" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>Chat on WhatsApp</a></div>
@else
<div class="help-list">@foreach($results as $result)<a href="{{ $result->url() }}"><span>{{ $result->title }}<small>{{ $result->category->name }} · {{ Str::limit(\App\Services\SupportBot::present($result->answer),120) }}</small></span><i data-lucide="chevron-right"></i></a>@endforeach</div>
@endif
</div></section>
@endif

<section class="help-section" aria-labelledby="topics-title"><div class="wrap">
<div class="section-head"><span class="eyebrow">Browse by topic</span><h2 id="topics-title">Guides for every part of the counter.</h2></div>
<div class="help-grid">
@foreach($categories as $category)
<a class="help-card" href="{{ $category->url() }}" data-reveal>
<span class="chip-icon" aria-hidden="true"><i data-lucide="{{ $category->icon }}"></i></span>
<h3>{{ $category->name }}</h3>
<p>{{ $category->description }}</p>
<small>{{ $category->articles_count }} {{ Str::plural('article',$category->articles_count) }} <i data-lucide="arrow-right"></i></small>
</a>
@endforeach
</div>
</div></section>

<section class="help-section"><div class="wrap help-two">
<div class="stack" style="gap:16px">
<div class="stack-tight"><span class="eyebrow">Frequently asked</span><h2 style="font-size:var(--text-2xl)">Quick answers</h2></div>
<div class="help-faq">
@foreach($faqs as $faq)
<details><summary>{{ $faq->title }}</summary><div><p>{{ \App\Services\SupportBot::present($faq->answer) }}</p><a class="link" href="{{ $faq->url() }}">Read the full guide <i data-lucide="arrow-right"></i></a></div></details>
@endforeach
</div>
<a class="link" href="/faq">See all frequently asked questions <i data-lucide="arrow-right"></i></a>
</div>
<div class="stack" style="gap:16px">
@if($starting->isNotEmpty())
<div class="panel stack" style="gap:8px">
<span class="eyebrow">Getting started</span>
<div class="help-list">@foreach($starting as $item)<a href="{{ $item->url() }}"><span>{{ $item->title }}</span><i data-lucide="chevron-right"></i></a>@endforeach</div>
</div>
@endif
@include('help.contact')
</div>
</div></section>
</x-layout>
