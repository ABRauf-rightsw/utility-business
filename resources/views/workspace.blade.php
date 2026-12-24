<x-layout :title="$tenant->name">
@php($base='/workspace/'.$tenant->id)
<div class="page">
<section class="page-hero">
<div><span class="eyebrow">Overview · {{$tenant->industry}} · {{$tenant->city}}</span><h1>{{$tenant->name}}</h1><p>Welcome back, {{auth()->user()->name}}. Here is how the counter is doing this week.</p></div>
<div class="actions">
@can('viewProducts',$tenant)<a class="btn soft" href="{{$base}}/catalog"><i data-lucide="package"></i>Products</a>@endcan
@can('issueInvoices',$tenant)<a class="btn" href="{{$base}}/invoices/new"><i data-lucide="plus"></i>New invoice</a>@endcan
</div></section>
@can('viewSales',$tenant)
<div class="metrics">
@foreach([['trending-up','Sales this week · '.$tenant->currency,\App\Models\Invoice::amount($totals->revenue),null],['file-text','Invoices this week',$totals->bills,null],['triangle-alert','Low stock',$low,'warning'],['package','Out of stock',$out.' / '.$tracked,'danger']] as [$icon,$label,$value,$tone])
<x-stat :icon="$icon" :label="$label" :value="$value" :tone="$tone" :lead="$loop->first" :href="auth()->user()->can('viewProducts',$tenant)&&$loop->index>=2?$base.'/inventory?filter='.($loop->index===2?'low':'out'):null" :foot="$loop->index>=2?($loop->index===2?'At or below reorder level':'Tracked items with zero balance'):null"/>
@endforeach</div>
<div class="chart-grid">
<article class="panel">
<div class="panel-title"><div><span class="eyebrow">Last 7 days · {{$tenant->currency}}</span><h2>Daily sales</h2></div><x-status value="Peak day highlighted" tone="warning"/></div>
@php($peak=max(1,max($days)))
<div class="bar-chart" role="list" aria-label="Sales by date" style="--cols:{{count($days)}}">
@foreach($days as $day=>$amount)
<div role="listitem" @class(['bar-col','peak'=>$amount>0&&$amount==max($days)]) title="{{$day}} · {{\App\Models\Invoice::amount($amount)}}">
<div class="bar-track"><span class="bar-value">{{\App\Models\Invoice::amount($amount)}}</span><span class="bar" style="--v:{{round($amount/$peak*100,2)}}%;--i:{{$loop->index}}"></span></div>
<b class="bar-day">{{$day}}</b></div>
@endforeach</div></article>
<article class="panel">
<div class="panel-title"><div><span class="eyebrow">This week · {{$tenant->currency}}</span><h2>Top products by sales</h2></div></div>
@forelse($sales->take(5) as $row)
<div class="ranking"><div class="ranking-row"><span class="rank">{{$loop->iteration}}</span><b>{{$row->product?->name??$row->label}}</b><span>{{\App\Models\Invoice::amount($row->revenue)}}</span></div>
<div class="meter" role="presentation"><i style="--v:{{round($row->revenue/max(1,$sales->first()->revenue)*100,2)}}%"></i></div></div>
@empty<x-empty icon="chart-column" title="No products sold this week.">Issued invoices appear here automatically.</x-empty>@endforelse
<a class="link" style="margin-top:12px" href="{{$base}}/sales?period=week">Explore product sales <i data-lucide="arrow-up-right"></i></a></article>
</div><p class="hint">Excludes sample invoices · {{$tenant->timezone}}</p>
@else
<div class="panel stack"><h2 style="font-size:var(--text-lg)">Welcome, {{auth()->user()->name}}</h2><p>Your business owner controls which tools you can access.</p></div>
@endcan
@php($links=array_filter([
 auth()->user()->can('issueInvoices',$tenant)?['file-text','New invoice',$base.'/invoices/new']:null,
 auth()->user()->can('viewInvoices',$tenant)?['receipt','Invoices',$base.'/invoices']:null,
 auth()->user()->can('collectPayments',$tenant)?['hand-coins','Customer khata',$base.'/khata']:null,
 auth()->user()->can('viewProducts',$tenant)?['boxes','Inventory',$base.'/inventory']:null,
 auth()->user()->can('receiveStock',$tenant)?['truck','Receive stock',$base.'/receipts/new']:null,
 auth()->user()->can('manage',$tenant)?['users','Employees',$base.'/employees']:null,
 auth()->user()->can('viewActivity',$tenant)?['scroll-text','Activity log',$base.'/activity']:null,
]))
@if($links)
<section class="panel"><div class="panel-title"><h2>Shortcuts</h2></div>
<div class="shortcuts">@foreach($links as [$icon,$label,$href])<a class="shortcut" href="{{$href}}"><span class="chip-icon" style="width:32px;height:32px"><i data-lucide="{{$icon}}"></i></span><span>{{$label}}</span><i data-lucide="arrow-up-right"></i></a>@endforeach</div></section>
@endif
</div></x-layout>
