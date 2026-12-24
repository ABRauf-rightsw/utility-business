<x-layout :title="\App\Services\SeoMeta::HOME[0]" :description="\App\Services\SeoMeta::HOME[1]" :offers="$plans->map->offer()->all()">
{{-- Hero --}}
<section class="hero" data-dark data-scroll>
<div class="hero-sky" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
<div class="hero-floor" aria-hidden="true"><div></div></div>
<div class="hero-spot" aria-hidden="true"></div>
<div class="hero-grain" aria-hidden="true"></div>
<div class="wrap hero-grid">
<div class="hero-copy">
<a class="hero-tag" href="/how-it-works"><b>PKR</b>Utility Businesses Pakistan <i data-lucide="arrow-right"></i></a>
<h1 class="inventory-heading"><span class="line"><span>Online inventory software</span></span><span class="line"><span><em class="ink">for Pakistani shops.</em></span></span></h1>
<p class="lead">{{$intro}}</p>
<div class="actions"><a class="btn large" href="/register">Start free trial <i data-lucide="arrow-right" class="arrow"></i></a><a href="/business/inventory-management-software" class="btn large soft"><i data-lucide="circle-play"></i> See stock tracking</a></div>
<div class="fine"><span><i data-lucide="check"></i>14 days from approval</span><span><i data-lucide="check"></i>No card required</span><span><i data-lucide="check"></i>Prices in PKR</span></div>
</div>
<div class="stage3d" aria-hidden="true">
<div class="scene">
<div class="layer l5"><div class="orbit-ring"></div></div>
<div class="layer l1"><div class="float glass mock" style="height:100%">
<div class="mock-bar"><i></i><i></i><i></i><span>Example workspace</span></div>
<div class="mock-body"><div class="mock-side"><i></i><i></i><i></i><i></i><i></i></div>
<div class="mock-main">
<div class="mock-kpis"><div><small>Sales this week</small><b>PKR 357,000</b></div><div><small>Invoices</small><b>420</b></div><div><small>Low stock</small><b>3</b></div></div>
<div class="mock-chart">@foreach([40,44,38,52,47,82,74] as $i=>$v)<i style="--v:{{$v}}%;--i:{{$i}}"></i>@endforeach</div>
<div class="mock-rows">@foreach(['Rice · loose'=>92,'Sugar · 1 kg pack'=>64,'Cooking oil'=>41] as $name=>$v)<div><b>{{$name}}</b><i style="--v:{{$v}}%"></i></div>@endforeach</div>
</div></div></div></div>
<div class="layer l2"><div class="float glass card-mini">
<header><small>Invoice · INV-000001</small><x-status value="Paid" tone="success"/></header>
<div class="line-item"><span>Rice 2.5 kg × 320</span><b>800.00</b></div>
<div class="line-item"><span>Packets 2 × 60</span><b>120.00</b></div>
<div class="sum"><span class="subtle">Total</span><strong>PKR 920</strong></div>
</div></div>
<div class="layer l3"><div class="float glass card-mini">
<header><small>Stock · Rice</small><span class="delta">−10 kg</span></header>
<div class="big">990 <small>kg left</small></div>
<span class="hint">From 1,000 kg after one invoice</span>
</div></div>
<div class="layer l4"><div class="float glass chip-toggle"><span class="switch-ui"></span>Cashier can issue invoices</div></div>
</div>
</div>
</div>
</section>

{{-- Industry marquee --}}
@php($trades=array_slice(config('business.industries'),0,22))
<div class="marquee-band" aria-label="Industries">
<div class="marquee">
@foreach([false,true] as $copy)
<ul @if($copy) aria-hidden="true" @endif>@foreach($trades as $name)<li><a href="/industries?find={{urlencode($name)}}" @if($copy) tabindex="-1" @endif><span><x-industry-icon :name="$name"/></span>{{$name}}</a></li>@endforeach
<li><a href="/industries" @if($copy) tabindex="-1" @endif><span><i data-lucide="arrow-up-right"></i></span>All industries</a></li></ul>
@endforeach
</div></div>

{{-- Scroll story --}}
<section class="section">
<div class="wrap">
<div class="section-head" data-reveal><span class="eyebrow">Stock and billing</span><h2>Follow a sale from the shelf <em class="mark">to the invoice.</em></h2></div>
<div class="story" data-story>
<div class="story-stage" aria-hidden="true"><div class="screens">
@foreach([0,1,2] as $step)<div class="story-screen">@include('partials.story-visual',['step'=>$step])</div>@endforeach
</div></div>
<div class="story-steps">
@foreach([
['Track stock online','Start with 1,000 kg of rice. Invoice 10 kg and the available balance becomes 990 kg. Click the balance to see how it changed.','/business/inventory-management-software','Try the stock calculator'],
['Make a shop invoice','Search by name or code, check the price in PKR and print the bill with your shop logo. The original bill keeps its details if a price changes.','/business/shop-invoicing-software','See a billing example'],
['Share the counter','Let a cashier make bills while you control the product list. Review who issued an invoice in your activity log.','/business/employee-management-software','Set up employee access'],
] as $i=>[$heading,$text,$href,$cta])
<article class="story-step">
<span class="idx">0{{$i+1}}</span>
<h3>{{$heading}}</h3><p>{{$text}}</p>
<a class="link" href="{{$href}}">{{$cta}} <i data-lucide="arrow-up-right"></i></a>
<div class="mobile-visual" aria-hidden="true">@include('partials.story-visual',['step'=>$i])</div>
</article>
@endforeach
</div></div></div></section>

{{-- Workspace bento --}}
<section class="section paper-band ruled">
<div class="wrap">
<div class="section-head row" data-reveal><div><span class="eyebrow">Inside your workspace</span><h2>Make your catalog fit your business.</h2></div><p>Every business keeps its own fields, columns, photos and team.</p></div>
<div class="bento" data-stagger>
<div class="tile wide" data-reveal="scale" data-tilt>
<span class="chip-icon"><i data-lucide="columns-3"></i></span>
<h3>Choose your own fields</h3><p>Keep the details you need on each product. Try a different catalog below.</p>
@include('field-demo')
</div>
<div class="tile narrow ink" data-reveal="scale" data-tilt>
<span class="chip-icon"><i data-lucide="image"></i></span>
<h3>Lightweight photos</h3><p>Upload a product photo or logo. We resize and compress it before saving.</p>
<div class="compress" aria-hidden="true"><span class="src">JPG</span><i data-lucide="arrow-right"></i><span class="dst">WebP</span></div>
</div>
<div class="tile narrow brand" data-reveal="scale" data-tilt>
<span class="chip-icon"><i data-lucide="shield-check"></i></span>
<h3>Separate workspaces</h3><p>Each business has its own members, products, fields and activity history.</p>
<div class="workspaces" aria-hidden="true"><div>Pharmacy</div><div>Grocery</div><div>Your shop</div></div>
</div>
</div></div></section>

{{-- Calculator --}}
<section class="section dark-band calc-band" data-dark>
<div class="wrap">
<div class="section-head center" data-reveal><span class="eyebrow">Explore the numbers</span><h2>How much could you sell?</h2><p>Change the order size and daily volume to compare sales scenarios in PKR.</p></div>
@include('preview')
</div></section>

{{-- How it works --}}
<section class="section">
<div class="wrap">
<div class="section-head" data-reveal><span class="eyebrow">Getting started</span><h2>From registration to your first product.</h2></div>
<div class="steps-line" data-reveal>
@foreach(['Apply for access'=>'Enter your business name, city and industry.','Verify your email'=>'Follow the link in your inbox. Track approval from My businesses.','Shape your catalog'=>'Add fields, upload a photo and save your first product.'] as $label=>$text)
<div class="step"><span class="num">0{{$loop->iteration}}</span><h3>{{$label}}</h3><p>{{$text}}</p></div>
@endforeach
</div></div></section>

{{-- Guides --}}
<section class="section tight">
<div class="wrap">
<div class="section-head row" data-reveal><div><span class="eyebrow">Industry guides</span><h2>Inventory and billing for your shop</h2></div><a class="link" href="/industries">Browse all industries <i data-lucide="arrow-up-right"></i></a></div>
<p class="lead">See how a <a class="link" href="/business/kiryana-store-software">kiryana store bills loose groceries</a>, a <a class="link" href="/business/pharmacy-management-software">medical store tracks batches</a> or a wholesaler records udhaar and jama in a <a class="link" href="/business/digital-khata-software">digital khata</a>.</p>
@include('guides')
</div></section>

@if($posts->isNotEmpty())
<section class="section tight">
<div class="wrap">
<div class="section-head row" data-reveal><div><span class="eyebrow">Utility blog</span><h2>Field notes</h2></div><a class="link" href="/blog">Read all articles <i data-lucide="arrow-up-right"></i></a></div>
@include('post-list')
</div></section>
@endif

{{-- Pricing --}}
<section class="section">
<div class="wrap">
<div class="section-head row" data-reveal><div><span class="eyebrow">Plans in PKR</span><h2>Inventory software pricing</h2></div><a class="link" href="/pricing">Compare plans <i data-lucide="arrow-up-right"></i></a></div>
<x-plans :plans="$plans"/>
<p class="muted" style="margin-top:10px;font-size:var(--text-sm)">Business owners can request a plan by manual transfer. Access starts after payment verification or at the end of the current term.</p>
</div></section>

{{-- Offer + FAQ --}}
<section class="section tight">
<div class="wrap offer-split">
<div class="offer" data-reveal="left"><span class="eyebrow">Workspace preview</span><p class="price">PKR 0 <span>/ 14 days</span></p><p>Your trial starts on approval. Explore the catalog, custom fields and business profile without entering payment details.</p><a href="/register" class="btn large">Get started <i data-lucide="arrow-right" class="arrow"></i></a></div>
<div class="faq" data-reveal><span class="eyebrow">Common questions</span><h2>Before you start</h2>
@foreach(['Can I choose my own product columns?'=>'Yes. Add text, number, date or email fields and choose which columns to show.','What happens to my product photos?'=>'They are converted to WebP and kept in private storage for your business.','What happens after 14 days?'=>'Access ends automatically. Your records remain stored. Compare the subscription periods on Pricing or contact us with a question.','How do I get help?'=>'Visit the help center or send the platform owner a message through Contact.'] as $q=>$a)
<details @if($loop->first) open @endif><summary>{{$q}}</summary><p>{{$a}}</p></details>@endforeach</div>
</div></section>

{{-- Closing CTA --}}
<section class="wrap" data-dark>
<div class="cta-band" data-reveal="tilt"><span class="orbit" aria-hidden="true"></span>
<div class="stack"><span class="eyebrow">Utility Businesses</span><h2>Ready to open your workspace?</h2><p>Apply in a few minutes. An administrator reviews each business before the trial starts.</p></div>
<a class="btn large" href="/register">Create a business <i data-lucide="arrow-right" class="arrow"></i></a>
</div></section>
</x-layout>
