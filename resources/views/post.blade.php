@php
$article=['headline'=>$post->title,'datePublished'=>$post->published_at->toIso8601String(),'dateModified'=>$post->updated_at->toIso8601String(),'articleSection'=>$post->category];
if($post->cover)$article['image']=\App\Services\PublicSeo::url('/blog/'.$post->slug.'/cover');
@endphp
<x-layout :article="$article" :title="$post->title" :description="Str::limit($post->body,145)">
<section class="page-intro"><div class="wrap reading">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><a href="/blog">Blog</a><i data-lucide="chevron-right"></i><span>{{$post->category}}</span></nav>
<span class="eyebrow">{{$post->category}} · {{$post->published_at->timezone('Asia/Karachi')->format('d M Y')}}</span>
<h1 class="page-heading">{{$post->title}}</h1>
</div></section>
<article class="section tight"><div class="wrap reading article-body" data-read-body>
@if($post->cover)<img class="article-cover" src="/blog/{{$post->slug}}/cover" alt="{{$post->title}}">@endif
<p class="copy">{{$post->body}}</p>
<div class="related"><a href="/business/inventory-management-software"><i data-lucide="package"></i>Stock tracking guide</a><a href="/pricing"><i data-lucide="tags"></i>Compare plans</a><a href="/blog"><i data-lucide="arrow-left"></i>All articles</a></div>
</div></article>
</x-layout>
