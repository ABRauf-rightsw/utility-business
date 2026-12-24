<x-layout title="Help Center articles"><div class="page">
<x-page-head title="Help Center articles" eyebrow="Super Admin · Support" :count="$articles->total()" description="One knowledge base feeds the Help Center, the FAQ page and the support assistant." back="/platform/support" backLabel="Support assistant">
<a class="btn" href="/platform/support/articles/new"><i data-lucide="plus"></i>New article</a>
</x-page-head>
<section class="panel sheet">
<form class="sheet-tools" method="get" role="search">
<div class="filters">
<input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Search titles" aria-label="Search titles">
<select name="category" aria-label="Category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(($filters['category'] ?? null)==$category->id)>{{ $category->name }}</option>@endforeach</select>
<select name="status" aria-label="Status"><option value="">Any status</option><option value="published" @selected(($filters['status'] ?? null)==='published')>Published</option><option value="draft" @selected(($filters['status'] ?? null)==='draft')>Draft</option></select>
<button class="btn soft"><i data-lucide="sliders-horizontal"></i>Filter</button>
</div>
</form>
<div class="records">
@forelse($articles as $article)
<div class="record"><div class="record-main"><span class="chip-icon" @unless($article->isPublished()) data-tone="neutral" @endunless><i data-lucide="{{ $article->category->icon }}"></i></span><div><h3>{{ $article->title }}</h3><p>{{ $article->category->name }} · position {{ $article->position }} · updated {{ $article->updated_at->diffForHumans() }}</p></div></div>
<div class="actions">
<x-status :value="$article->isPublished()?'Published':'Draft'"/>
@if($article->in_bot)<span class="pill" data-tone="brand">Assistant</span>@endif
@if($article->is_faq)<span class="pill" data-tone="info">FAQ</span>@endif
@if($article->noindex)<x-status value="Hidden from search"/>@endif
@if($article->isPublished())<a class="btn ghost sm" href="{{ $article->url() }}" target="_blank" rel="noopener" aria-label="View {{ $article->title }}"><i data-lucide="external-link"></i></a>@endif
<a class="btn soft sm" href="/platform/support/articles/{{ $article->id }}"><i data-lucide="pencil"></i>Edit</a>
</div></div>
@empty<x-empty icon="book-open" title="No articles match these filters"/>@endforelse
</div>
@if($articles->hasPages())<div class="sheet-foot">{{ $articles->links() }}</div>@endif
</section>
</div></x-layout>
