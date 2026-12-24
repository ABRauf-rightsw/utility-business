@php
[$searchTitle,$searchDescription]=\App\Services\SeoMeta::pageMeta($page);
$faqs=$page->slug==='faq'?\App\Models\HelpArticle::published()->where('is_faq',true)->with('category')->orderBy('help_category_id')->orderBy('position')->get():collect();
$faqSchema=$faqs->isEmpty()?[]:[['@type'=>'FAQPage','@id'=>\App\Services\PublicSeo::url('/faq').'#faq','mainEntity'=>$faqs->map(fn($f)=>['@type'=>'Question','name'=>$f->title,'acceptedAnswer'=>['@type'=>'Answer','text'=>\App\Services\SupportBot::present($f->answer)]])->values()->all()]];
@endphp
<x-layout :title="$searchTitle" :description="$searchDescription" :schema="$faqSchema">
@php($guide=str_ends_with($page->slug,'-software'))
<section class="page-intro"><div class="wrap">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i>@if($guide)<a href="/industries">Guides</a><i data-lucide="chevron-right"></i>@endif<span>{{$page->title}}</span></nav>
<span class="eyebrow">{{$guide?'Industry guide':(in_array($page->slug,['privacy','terms','refund','subscription','cookies','disclaimer'])?'Policy':'Utility Businesses')}}</span>
<h1 class="page-heading">{{$page->title}}</h1>
</div></section>
<article class="section tight"><div class="wrap reading article-body" data-read-body>
<p class="copy">{{$page->body}}</p>
@if($faqs->isNotEmpty())
<div class="help-faq stack" style="gap:28px;margin-top:8px">
@foreach($faqs->groupBy('help_category_id') as $group)
<section class="stack-tight" aria-labelledby="faq-{{$group->first()->category->slug}}">
<h2 id="faq-{{$group->first()->category->slug}}" style="font-size:var(--text-xl)">{{$group->first()->category->name}}</h2>
<div>@foreach($group as $faq)<details><summary>{{$faq->title}}</summary><div><p>{{\App\Services\SupportBot::present($faq->answer)}}</p><a class="link" href="{{$faq->url()}}">Read the full guide <i data-lucide="arrow-right"></i></a></div></details>@endforeach</div>
</section>
@endforeach
<div class="help-feedback"><span>Did not find your question? Browse the <a class="link" href="/help">Help Center</a> or ask our support team.</span><a class="btn sm wa-btn" href="/support/whatsapp?from=faq" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>Ask on WhatsApp</a></div>
</div>
@endif
@if($guide)
@include('trade-guide')
@endif
@if(in_array($page->slug,['subscription','features','faq','how-it-works','refund','about']))<div class="related"><a href="/pricing"><i data-lucide="tags"></i>Compare subscription prices</a><a href="/business/inventory-management-software"><i data-lucide="package"></i>How stock tracking works</a></div>@endif
@if($page->slug==='contact')
<div class="help-contact" style="margin-block:8px 0"><span class="chip-icon" data-tone="accent" aria-hidden="true"><i data-lucide="message-circle"></i></span><h2>WhatsApp support</h2><p>For the quickest reply, message our support team on WhatsApp at {{\App\Services\SupportSettings::whatsappDisplay()}}. Never send passwords or payment PINs.</p><div class="actions"><a class="btn wa-btn" href="/support/whatsapp?from=contact" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>Chat on WhatsApp</a><a class="btn ghost" style="--btn-fg:#e3ece8" href="/help"><i data-lucide="book-open"></i>Help Center</a></div></div>
<form class="panel stack contact-form" action="/contact" method="post">@csrf
<div class="stack-tight"><span class="eyebrow">Send a message</span><h2 style="font-size:var(--text-xl)">Contact the platform owner</h2></div>
<label>Your email<input name="email" type="email" required maxlength="200" autocomplete="email"></label>
<label>Message
@php($plan=\App\Models\SubscriptionPlan::published()->firstWhere('months',request()->integer('plan')))
<textarea name="message" rows="6" required maxlength="3000">{{old('message',$plan?'I would like to ask about the '.$plan->name.' plan at '.$plan->displayPrice().'.':'')}}</textarea></label>
<p class="notice"><i data-lucide="info"></i>Use test details during preview. Leave out passwords and financial information.</p>
<div class="form-actions"><button class="btn large">Send message <i data-lucide="send"></i></button></div>
</form>
@endif
@if($page->slug==='solutions')@include('guides')@endif
<div class="cta-band" style="margin-top:24px"><span class="orbit" aria-hidden="true"></span><div class="stack"><span class="eyebrow">Get started</span><h2 style="font-size:var(--text-2xl)">Register your business.</h2><p>Your 14-day trial starts after approval.</p></div><div class="actions"><a class="btn large" href="/register">Register a business <i data-lucide="arrow-right" class="arrow"></i></a><a class="link" style="color:#fff" href="/help">Help center</a></div></div>
</div></article>
@if($page->slug==='demo')<section class="section dark-band" data-dark><div class="wrap"><div class="section-head center"><span class="eyebrow">Interactive example</span><h2>Project a week of sales.</h2></div>@include('preview')</div></section>@endif
</x-layout>
