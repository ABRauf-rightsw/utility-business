<x-layout :title="\App\Services\SeoMeta::BLOG[0].($posts->currentPage()>1?' · Page '.$posts->currentPage():'')" :description="\App\Services\SeoMeta::BLOG[1]">
<section class="page-intro"><div class="wrap">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><span>Blog</span></nav>
<span class="eyebrow">The Utility blog</span><h1 class="page-heading">Inventory and billing guides</h1><p class="lead">{{$intro}}</p>
@can('publish')<div class="actions"><a class="btn soft" href="/platform/posts"><i data-lucide="pen-line"></i>Manage articles</a></div>@endcan
</div></section>
<section class="section tight"><div class="wrap">
@include('post-list'){{$posts->links()}}
</div></section>
</x-layout>
