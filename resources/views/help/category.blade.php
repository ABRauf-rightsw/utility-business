<x-layout :title="$category->name.' · Help Center'" :description="$category->description ?: 'Help Center answers about '.Str::lower($category->name).' in Utility Businesses.'" :crumbs="['Help Center'=>'/help']">
<section class="page-intro"><div class="wrap">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><a href="/help">Help Center</a><i data-lucide="chevron-right"></i><span>{{ $category->name }}</span></nav>
<span class="eyebrow">Help topic</span>
<h1 class="page-heading">{{ $category->name }}</h1>
@if($category->description)<p style="max-width:60ch;margin-top:12px;font-size:var(--text-md)">{{ $category->description }}</p>@endif
</div></section>
<section class="help-section"><div class="wrap help-two">
<div class="stack" style="gap:16px">
<h2 class="sr-only">Articles</h2>
<div class="help-list">
@foreach($articles as $article)
<a href="{{ $article->url() }}"><span>{{ $article->title }}<small>{{ Str::limit(\App\Services\SupportBot::present($article->answer),140) }}</small></span><i data-lucide="chevron-right"></i></a>
@endforeach
</div>
</div>
<div class="stack" style="gap:16px">
<nav class="panel stack" style="gap:8px" aria-labelledby="other-topics">
<span class="eyebrow" id="other-topics">Other topics</span>
<div class="help-list">@foreach($others as $other)<a href="{{ $other->url() }}"><span>{{ $other->name }}</span><i data-lucide="chevron-right"></i></a>@endforeach</div>
</nav>
@include('help.contact')
</div>
</div></section>
</x-layout>
