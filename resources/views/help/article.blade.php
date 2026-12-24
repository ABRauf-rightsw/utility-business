@php
$meta=['headline'=>$article->title,'datePublished'=>$article->published_at->toIso8601String(),'dateModified'=>$article->updated_at->toIso8601String(),'articleSection'=>$article->category->name];
@endphp
<x-layout :article="$meta" :title="$article->metaTitle()" :description="$article->metaDescription()" :noindex="$article->noindex" :crumbs="['Help Center'=>'/help',$article->category->name=>$article->category->url()]">
<section class="page-intro"><div class="wrap">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><a href="/help">Help Center</a><i data-lucide="chevron-right"></i><a href="{{ $article->category->url() }}">{{ $article->category->name }}</a></nav>
<span class="eyebrow">{{ $article->category->name }}</span>
<h1 class="page-heading">{{ $article->title }}</h1>
<p style="color:var(--ink-3);font-size:var(--text-xs);font-weight:700">Updated <time datetime="{{ $article->updated_at->toDateString() }}">{{ $article->updated_at->format('j F Y') }}</time></p>
</div></section>
<section class="help-section"><div class="wrap help-article">
<article class="stack" style="gap:24px" data-read-body>
<p class="help-summary">{{ \App\Services\SupportBot::present($article->answer) }}</p>
@if(trim((string)$article->body)!=='')<div class="prose-help">{!! $article->html() !!}</div>@endif
<div class="help-feedback"><span>Did not solve your problem?</span><a class="btn sm wa-btn" href="/support/whatsapp?from=article" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>Ask on WhatsApp</a></div>
</article>
<aside class="help-aside">
@if($related->isNotEmpty())
<nav class="panel stack" style="gap:8px" aria-labelledby="related-title">
<span class="eyebrow" id="related-title">Related articles</span>
<div class="help-list">@foreach($related as $item)<a href="{{ $item->url() }}"><span>{{ $item->title }}</span><i data-lucide="chevron-right"></i></a>@endforeach</div>
<a class="link" href="{{ $article->category->url() }}">All {{ Str::lower($article->category->name) }} articles <i data-lucide="arrow-right"></i></a>
</nav>
@endif
@include('help.contact',['from'=>'article'])
</aside>
</div></section>
</x-layout>
