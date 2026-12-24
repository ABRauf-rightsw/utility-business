<x-layout title="Blog manager"><div class="page">
<section class="page-hero"><div><span class="eyebrow">Super Admin · Editorial</span><h1>Blog manager</h1><p>{{$posts->total()}} articles across drafts and published posts</p></div>
<div class="actions"><a class="btn soft" href="/blog" target="_blank" rel="noopener"><i data-lucide="globe"></i>View blog</a><a class="btn" href="/platform/posts/new"><i data-lucide="plus"></i>New article</a></div></section>
<section class="panel sheet"><div class="sheet-head"><h2 style="font-size:var(--text-md)">Articles</h2></div>
<div class="records">
@forelse($posts as $post)<div class="record"><div class="record-main"><span class="chip-icon" @if(!$post->published_at) data-tone="neutral" @endif><i data-lucide="newspaper"></i></span><div><h3>{{$post->title}}</h3><p>{{$post->category}} · Updated {{$post->updated_at->diffForHumans()}}</p></div></div>
<div class="actions"><x-status :value="$post->published_at?'Published':'Draft'" :tone="$post->published_at?'success':'info'"/><a class="btn soft sm" href="/platform/posts/{{$post->id}}"><i data-lucide="pencil"></i>Edit article</a></div></div>
@empty<x-empty icon="newspaper" title="Write your first article."/>@endforelse</div>
@if($posts->hasPages())<div class="sheet-foot">{{$posts->links()}}</div>@endif
</section></div></x-layout>
