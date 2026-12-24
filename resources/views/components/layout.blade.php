@props(['offers'=>[],'article'=>null,'crumbs'=>[],'schema'=>[],'noindex'=>false,'title'=>'Business workspaces for Pakistan','description'=>'Manage your catalog, business profiles and team access with Utility Businesses.'])
@php
// Error pages for unmatched URLs render without the session middleware that shares $errors.
$errors??=new \Illuminate\Support\ViewErrorBag;
$admin=request()->is('platform','platform/*');
$desk=$admin||request()->is('workspace/*','dashboard');
$auth=!$desk&&request()->is('login','register','forgot-password','reset-password/*','verify-email');
$business=request()->route('business');
$prefix='/workspace/'.$business;
$private=\App\Services\PublicSeo::privatePage();
$canonical=$private?null:\App\Services\PublicSeo::canonical();
$seo=$private?null:\App\Services\SeoMeta::override();
$title=$seo['title']??null?:$title;
$description=Str::squish($seo['description']??null?:$description);
$noindex=$noindex||!empty($seo['noindex']);
$site=\App\Services\SupportSettings::get('seo_site_name');
$documentTitle=request()->is('/') ? $site.' · '.$title : $title.' · '.$site;
$ogImage=$seo['og_image']??null?:($article['image']??null?:(\App\Services\SupportSettings::get('seo_og_image')?:null));
if($ogImage&&str_starts_with($ogImage,'/'))$ogImage=\App\Services\PublicSeo::url($ogImage);
$verification=$private?'':\App\Services\SupportSettings::get('seo_google_verification');
$analytics=$private?null:\App\Services\PublicSeo::analyticsId();
$bot=!$auth&&\App\Services\SupportSettings::botVisible($desk);
$user=auth()->user();
$initials=$user?collect(preg_split('/\s+/',trim($user->name)))->filter()->take(2)->map(fn($w)=>mb_substr($w,0,1))->implode(''):'';
$member=$business?app(\App\TenantContext::class)->member():null;
$currentBusiness=$member?->tenant;
@endphp
<!doctype html><html lang="en-PK"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $documentTitle }}</title><meta name="description" content="{{ $description }}">
<meta name="theme-color" content="#07110e">
@if($private)
<meta name="robots" content="noindex, nofollow">
@else
@if($noindex)<meta name="robots" content="noindex, follow">@endif
@if($verification)<meta name="google-site-verification" content="{{$verification}}">@endif
<link rel="canonical" href="{{$canonical}}">
<meta property="og:type" content="{{$article?'article':'website'}}"><meta property="og:url" content="{{$canonical}}">
<meta property="og:site_name" content="{{ $site }}"><meta property="og:locale" content="en_PK">
<meta property="og:title" content="{{ $seo['og_title']??null?:$title }}"><meta property="og:description" content="{{ $seo['og_description']??null?:$description }}">
<meta name="twitter:card" content="{{isset($article['image'])?'summary_large_image':'summary'}}">
@if($ogImage)<meta property="og:image" content="{{$ogImage}}">@endif
<script type="application/ld+json">{!! json_encode(\App\Services\PublicSeo::graph($title,$description,$offers,$article,$crumbs,$schema),JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR) !!}</script>
@endif
@if($bot)<meta name="csrf-token" content="{{ csrf_token() }}">@endif
@if($analytics)<script async src="https://www.googletagmanager.com/gtag/js?id={{$analytics}}"></script><script src="/analytics.js" data-id="{{$analytics}}"></script>@endif
<script src="/theme-init.js"></script>
<link rel="icon" href="/mark.svg">@vite(['resources/css/app.css','resources/js/app.js'])
</head>
@if($desk)
<body class="desk">
<a class="skip" href="#main">Skip to content</a>
<div class="desk-shell">
<aside id="menu" class="side" aria-label="Workspace navigation">
<a class="side-brand" href="{{$admin?'/platform':'/dashboard'}}"><img src="/mark.svg" width="30" height="30" alt=""><span class="label">Utility Businesses</span></a>
@if($currentBusiness)
<a class="side-context" href="{{$prefix}}"><small>{{$member->role==='owner'?'Owner workspace':'Team workspace'}}</small><b>{{$currentBusiness->industry}}</b><span>{{$currentBusiness->city}}</span></a>
@elseif($admin)
<div class="side-context"><small>{{$user->can('publish')?'Super Admin':'Reviewer'}}</small><b>Platform console</b></div>
@endif
<nav class="side-nav">
@can('platform')
<p class="side-group">Platform</p>
<a href="/platform" data-tip="Overview"><i data-lucide="gauge"></i><span class="label">Overview</span></a>
<a href="/platform#requests" data-tip="Applications"><i data-lucide="building-2"></i><span class="label">Applications</span></a>
@endcan
@can('billing')
<p class="side-group">Billing</p>
<a href="/platform/digital-khata" data-tip="Digital Khata"><i data-lucide="book-open"></i><span class="label">Digital Khata</span></a>
<a href="/platform/subscriptions" data-tip="Subscriptions"><i data-lucide="receipt"></i><span class="label">Subscriptions</span></a>
<a href="/platform/payment-accounts" data-tip="Payment accounts"><i data-lucide="landmark"></i><span class="label">Payment accounts</span></a>
@endcan
@can('publish')
<p class="side-group">Content</p>
<a href="/platform/posts" data-tip="Blog manager"><i data-lucide="newspaper"></i><span class="label">Blog manager</span></a>
<a href="/platform#pages" data-tip="Website pages"><i data-lucide="panels-top-left"></i><span class="label">Website pages</span></a>
<a href="/platform/inbox" data-tip="Inbox"><i data-lucide="inbox"></i><span class="label">Inbox</span></a>
<p class="side-group">Support &amp; search</p>
<a href="/platform/support" data-tip="Support assistant"><i data-lucide="messages-square"></i><span class="label">Support assistant</span></a>
<a href="/platform/support/articles" data-tip="Help Center articles"><i data-lucide="life-buoy"></i><span class="label">Help Center articles</span></a>
<a href="/platform/seo" data-tip="Search &amp; SEO"><i data-lucide="search"></i><span class="label">Search &amp; SEO</span></a>
@endcan
<p class="side-group">Businesses</p>
<a href="/dashboard" data-tip="My businesses"><i data-lucide="store"></i><span class="label">My businesses</span></a>
@if($business)
<a href="{{$prefix}}" data-tip="Overview"><i data-lucide="layout-dashboard"></i><span class="label">Overview</span></a>
@if($member->role==='owner')<a href="{{$prefix}}/subscription" data-tip="Subscription"><i data-lucide="wallet"></i><span class="label">Subscription</span></a>@endif
@if(auth()->user()->can('viewSales',$currentBusiness)||auth()->user()->can('viewInvoices',$currentBusiness)||auth()->user()->can('collectPayments',$currentBusiness))
<p class="side-group">Sales</p>
@can('viewSales',$currentBusiness)<a href="{{$prefix}}/sales" data-tip="Product sales"><i data-lucide="trending-up"></i><span class="label">Product sales</span></a>@endcan
@can('viewInvoices',$currentBusiness)<a href="{{$prefix}}/invoices" data-tip="Invoices"><i data-lucide="file-text"></i><span class="label">Invoices</span></a>@endcan
@if(\App\Services\LedgerAccess::visible($currentBusiness))<a href="{{$prefix}}/digital-khata" data-tip="Digital Khata"><i data-lucide="wallet"></i><span class="label">Digital Khata</span></a>@endif
@can('collectPayments',$currentBusiness)<a href="{{$prefix}}/khata" data-tip="Invoice collections"><i data-lucide="hand-coins"></i><span class="label">Invoice collections</span></a>@endcan
@endif
@if(auth()->user()->can('viewProducts',$currentBusiness)||auth()->user()->can('receiveStock',$currentBusiness))
<p class="side-group">Stock</p>
@can('viewProducts',$currentBusiness)<a href="{{$prefix}}/catalog" data-tip="Products"><i data-lucide="package"></i><span class="label">Products</span></a>@endcan
@can('viewProducts',$currentBusiness)<a href="{{$prefix}}/inventory" data-tip="Inventory"><i data-lucide="boxes"></i><span class="label">Inventory</span></a>@endcan
@can('receiveStock',$currentBusiness)<a href="{{$prefix}}/receipts" data-tip="Deliveries"><i data-lucide="truck"></i><span class="label">Deliveries</span></a>@endcan
@endif
@if(auth()->user()->can('manage',$currentBusiness)||auth()->user()->can('viewActivity',$currentBusiness))
<p class="side-group">Team &amp; settings</p>
@can('manage',$currentBusiness)
<a href="{{$prefix}}/catalog#fields" data-tip="Custom fields"><i data-lucide="columns-3"></i><span class="label">Custom fields</span></a>
<a href="{{$prefix}}/employees" data-tip="Employees"><i data-lucide="users"></i><span class="label">Employees</span></a>
<a href="{{$prefix}}/profile" data-tip="Business profile"><i data-lucide="settings"></i><span class="label">Business profile</span></a>
@endcan
@can('viewActivity',$currentBusiness)<a href="{{$prefix}}/activity" data-tip="Activity log"><i data-lucide="scroll-text"></i><span class="label">Activity log</span></a>@endcan
@endif
@endif
</nav>
<div class="side-foot">
<a href="/help" data-tip="Help &amp; support"><i data-lucide="life-buoy"></i><span class="label">Help &amp; support</span></a>
<a href="/" data-tip="Public site"><i data-lucide="globe"></i><span class="label">Public site</span></a>
<div class="side-user"><span class="avatar" aria-hidden="true">{{$initials}}</span><div><b>{{$user->name}}</b><span>{{$user->email}}</span></div></div>
</div>
</aside>
<div class="side-scrim" aria-hidden="true"></div>
<div class="desk-main">
<header class="topbar">
<button id="toggle" type="button" class="icon" aria-controls="menu" aria-expanded="false" aria-label="Open navigation"><i data-lucide="menu"></i></button>
<button id="collapse" type="button" class="icon" aria-controls="menu" aria-pressed="false" aria-label="Collapse sidebar"><i data-lucide="panel-left"></i></button>
<ol class="crumbs" aria-label="Breadcrumb">
@if($admin)
<li><a href="/platform">Administration</a></li>
@elseif($currentBusiness)
<li><a href="/dashboard">Businesses</a></li>
@if(request()->path()!=='workspace/'.$business)<li><a href="{{$prefix}}">Workspace</a></li>@endif
@else
<li><a href="/dashboard">Workspace</a></li>
@endif
<li><span aria-current="page">{{$title}}</span></li>
</ol>
<div class="top-actions">
<button type="button" class="icon" aria-label="Toggle dark mode" id="theme" data-theme-toggle><i data-lucide="moon" class="when-light"></i><i data-lucide="sun" class="when-dark"></i></button>
<div class="dropdown">
<button type="button" class="user-btn" data-dropdown aria-controls="user-menu" aria-expanded="false" aria-haspopup="menu" aria-label="Account menu for {{$user->name}}"><span class="avatar" aria-hidden="true">{{$initials}}</span><span>{{$user->name}}</span><i data-lucide="chevron-down"></i></button>
<div class="menu-pop" id="user-menu" role="menu" hidden>
<div class="menu-head"><b>{{$user->name}}</b><span>{{$user->email}}</span></div>
<hr>
<a role="menuitem" href="/dashboard"><i data-lucide="store"></i>My businesses</a>
@can('platform')<a role="menuitem" href="/platform"><i data-lucide="gauge"></i>Platform console</a>@endcan
@if($currentBusiness)@can('manage',$currentBusiness)<a role="menuitem" href="{{$prefix}}/profile"><i data-lucide="settings"></i>Business profile</a>@endcan @endif
<a role="menuitem" href="/"><i data-lucide="globe"></i>Public site</a>
<hr>
<a role="menuitem" href="/help"><i data-lucide="life-buoy"></i>Help Center</a>
<a role="menuitem" href="/support/whatsapp?from=panel" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>WhatsApp support</a>
<hr>
<form method="post" action="/logout">@csrf<button role="menuitem" type="submit"><i data-lucide="log-out"></i>Sign out</button></form>
</div></div>
</div>
</header>
<main id="main" tabindex="-1">
@if($errors->any())<div class="page page-flash"><div role="alert" class="notice error"><i data-lucide="circle-alert"></i><div class="alert-list">@foreach($errors->all() as $message)<p>{{$message}}</p>@endforeach</div></div></div>@endif
{{$slot}}
</main>
</div>
</div>
@if(session('notice'))<div class="toast-stack"><div class="toast" role="status" data-autohide><span class="chip-icon"><i data-lucide="circle-check"></i></span><p>{{session('notice')}}</p><button type="button" data-dismiss aria-label="Dismiss"><i data-lucide="x"></i></button></div></div>@endif
@if($bot)@include('partials.support-bot')@endif
</body>
@elseif($auth)
<body class="auth">
<a class="skip" href="#main">Skip to content</a>
<div class="auth-shell">
<aside class="auth-art" aria-hidden="true">
<a class="brand" href="/" tabindex="-1"><img width="32" height="32" src="/mark.svg" alt="">Utility <span>Businesses</span></a>
<div class="stack" style="gap:20px">
<span class="eyebrow">Inventory · Invoices · Khata</span>
<h2>Run the counter from one clean ledger.</h2>
<p>Stock counts, branded PKR invoices and staff permissions for shops across Pakistan.</p>
<ul class="auth-points">
<li><span class="chip-icon"><i data-lucide="boxes"></i></span>Count stock by weight, pack or piece</li>
<li><span class="chip-icon"><i data-lucide="file-text"></i></span>Create branded invoices and track sales in PKR</li>
<li><span class="chip-icon"><i data-lucide="users"></i></span>Set employee permissions for billing and product edits</li>
</ul></div>
<p style="font-size:12px">14 days from approval · No card required</p>
<div class="orbit-ring"></div>
</aside>
<div class="auth-main">
<div class="auth-top"><a class="brand" href="/"><img width="30" height="30" src="/mark.svg" alt="">Utility <span>Businesses</span></a><span></span>
<div class="actions"><a class="back" href="/" aria-label="Back to site"><i data-lucide="arrow-left"></i><span>Back to site</span></a><button type="button" class="icon" aria-label="Toggle dark mode" id="theme" data-theme-toggle><i data-lucide="moon" class="when-light"></i><i data-lucide="sun" class="when-dark"></i></button></div></div>
<main id="main" class="auth-body" tabindex="-1">
<div class="stack" style="width:min(100%,620px);justify-items:center;gap:16px">
@if(session('notice'))<div role="status" class="notice success" style="width:min(100%,460px)"><i data-lucide="circle-check"></i><p>{{session('notice')}}</p></div>@endif
@if($errors->any())<div role="alert" class="notice error" style="width:min(100%,460px)"><i data-lucide="circle-alert"></i><div class="alert-list">@foreach($errors->all() as $message)<p>{{$message}}</p>@endforeach</div></div>@endif
{{$slot}}
</div>
</main>
</div>
</div>
</body>
@else
<body class="site" data-motion>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header" data-header><div class="wrap site-bar">
<a class="brand" href="/" aria-label="Utility Businesses home"><img width="32" height="32" src="/mark.svg" alt="">Utility <span>Businesses</span></a>
<nav id="menu" class="site-nav" aria-label="Main">@foreach(['features'=>'Features','industries'=>'Industries','pricing'=>'Pricing','blog'=>'Blog','help'=>'Help center'] as $url=>$label)<a @if(request()->is($url,$url.'/*')) aria-current="page" @endif href="/{{$url}}">{{$label}}</a>@endforeach
<div class="nav-cta">@auth<a class="btn large" href="{{auth()->user()->can('platform')?'/platform':'/dashboard'}}">Open dashboard</a>@else<a class="btn large" href="/register">Start free trial</a><a class="btn large soft" href="/login">Sign in</a>@endauth</div></nav>
<div class="site-actions"><button type="button" class="icon" aria-label="Toggle dark mode" id="theme" data-theme-toggle><i data-lucide="moon" class="when-light"></i><i data-lucide="sun" class="when-dark"></i></button>
@auth<a class="btn" href="{{auth()->user()->can('platform')?'/platform':'/dashboard'}}">Dashboard <i data-lucide="arrow-right" class="arrow"></i></a>
@else<a class="signin" href="/login">Sign in</a><a class="btn" href="/register">Get started <i data-lucide="arrow-right" class="arrow"></i></a>@endauth
<button id="toggle" type="button" class="icon" aria-controls="menu" aria-expanded="false" aria-label="Menu"><span class="menu-icon" aria-hidden="true"><i></i><i></i><i></i></span></button></div>
</div></header>
@if($article)<div class="read-progress" data-read-progress aria-hidden="true"></div>@endif
<main id="main" class="site-main" tabindex="-1">{{$slot}}</main>
@if(session('notice')||$errors->any())<div class="toast-stack" style="top:96px">
@if(session('notice'))<div class="toast" role="status" data-autohide><span class="chip-icon"><i data-lucide="circle-check"></i></span><p>{{session('notice')}}</p><button type="button" data-dismiss aria-label="Dismiss"><i data-lucide="x"></i></button></div>@endif
@if($errors->any())<div class="toast" role="alert"><span class="chip-icon"><i data-lucide="circle-alert"></i></span><p>@foreach($errors->all() as $message){{$message}} @endforeach</p><button type="button" data-dismiss aria-label="Dismiss"><i data-lucide="x"></i></button></div>@endif
</div>@endif
<footer class="site-footer"><div class="wrap">
<div class="foot"><div><a class="brand" href="/"><img width="32" height="32" src="/mark.svg" alt="">Utility <span>Businesses</span></a><p>Inventory, invoices and customer khata for businesses in Pakistan.</p><p>© {{date('Y')}} Utility Businesses</p></div>
@foreach(['Product'=>['features'=>'Features','industries'=>'Industries','solutions'=>'Solutions','pricing'=>'Pricing','demo'=>'Demo'],'Company'=>['about'=>'About','blog'=>'Blog','contact'=>'Contact','faq'=>'FAQ'],'Support'=>['help'=>'Help Center','help/getting-started'=>'Getting started','help/billing'=>'Billing help','help/security-support'=>'Security and support'],'Policies'=>['privacy'=>'Privacy policy','terms'=>'Terms and conditions','refund'=>'Refund policy','subscription'=>'Subscription policy','cookies'=>'Cookie policy','disclaimer'=>'Disclaimer']] as $group=>$links)
<div><b>{{$group}}</b>@foreach($links as $link=>$label)<a href="/{{$link}}">{{$label}}</a>@endforeach
@if($group==='Support')<a class="foot-wa" href="/support/whatsapp?from=footer" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>WhatsApp {{\App\Services\SupportSettings::whatsappDisplay()}}</a>@endif</div>
@endforeach</div>
<div class="foot-word" aria-hidden="true">Utility</div>
<div class="foot-base"><span>Prices in Pakistani rupees · Trial access starts after approval</span><span>Made for shops, pharmacies, wholesalers and services</span></div>
</div></footer>
@if($bot)@include('partials.support-bot')@endif
</body>
@endif
</html>
