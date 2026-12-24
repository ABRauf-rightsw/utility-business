<x-layout :title="$page->title" :description="\App\Services\SeoMeta::pricingDescription($plans)" :offers="$plans->map->offer()->all()">
<section class="page-intro"><div class="wrap">
<nav class="crumb-trail" aria-label="Breadcrumb"><a href="/">Home</a><i data-lucide="chevron-right"></i><span>Pricing</span></nav>
<span class="eyebrow">Utility Businesses · Plans</span><h1 class="page-heading">{{$page->title}}</h1><p class="lead">{{$page->body}}</p>
<div class="fine"><span><i data-lucide="check"></i>14-day trial after approval</span><span><i data-lucide="check"></i>No automatic renewal</span><span><i data-lucide="check"></i>Manual transfer, verified by an administrator</span></div>
</div></section>
<section class="section tight"><div class="wrap">
<x-plans :plans="$plans"/>
<div class="offer-split" style="margin-top:clamp(48px,6vw,88px)">
<div class="panel stack" data-reveal="left"><span class="eyebrow">Included in the trial</span><h2>What you can try</h2>
<ul class="stack" style="list-style:none;margin:0;padding:0;gap:12px">
@foreach(['Count stock by weight, pack or piece.','Create branded invoices and track sales in PKR.','Set employee permissions for billing and product edits.','Compare product sales this week or this month.'] as $feature)<li class="actions" style="flex-wrap:nowrap;align-items:flex-start"><span class="chip-icon" style="width:28px;height:28px"><i data-lucide="check"></i></span><span style="padding-top:3px">{{$feature}}</span></li>@endforeach
</ul>
<a href="/register" class="btn large">Apply for a 14-day trial <i data-lucide="arrow-right" class="arrow"></i></a></div>
<div class="faq" data-reveal><span class="eyebrow">Payments</span><h2>Before you choose</h2>
<details open><summary>How do I pay?</summary><p>After approval, open My businesses and select Manage subscription or Renew access. Transfer the exact plan price to a listed account and submit your transaction reference. A super admin verifies receipt before activating access. Never share a PIN or OTP.</p></details>
<details><summary>Will my trial renew automatically?</summary><p>No. Your trial starts on approval and ends after 14 days. There is no automatic renewal or charge.</p></details>
<details><summary>How does the stock count work?</summary><p>Enter an opening balance and selling unit. Issuing an invoice reduces the tracked balance. <a href="/business/inventory-management-software" class="link">See a worked example</a>.</p></details>
<div class="related" style="margin-top:20px"><a href="/subscription"><i data-lucide="file-text"></i>Subscription policy</a><a href="/refund"><i data-lucide="receipt"></i>Refund policy</a></div></div>
</div></div></section>
</x-layout>
