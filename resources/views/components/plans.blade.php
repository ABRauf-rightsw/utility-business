@props(['plans'])
@php($monthly=$plans->firstWhere('months',1))
<div class="plan-grid" data-stagger>
@foreach($plans as $plan)
@php($saving=$monthly?max(0,$monthly->price_minor*$plan->months-$plan->price_minor):0)
<article id="plan-{{$plan->months}}" @class(['plan-card','annual'=>$plan->months===12]) data-reveal>
<div class="between"><h3>{{$plan->name}}</h3>@if($saving)<span class="pill" data-tone="success">Save {{$plan->displayPrice($saving)}}</span>@endif</div>
<strong>{{$plan->displayPrice()}}</strong>
<p>for {{$plan->months}} {{Str::plural('month',$plan->months)}}</p>
<div class="rule"></div>
<p>Inventory, invoices, customer khata and employee access in one workspace.</p>
<a class="btn soft large" href="/contact?plan={{$plan->months}}">Ask about this plan <i data-lucide="arrow-right" class="arrow"></i></a>
</article>
@endforeach
</div>
@if($monthly)<p class="fine plan-note"><i data-lucide="info"></i>Savings compare the same period at the monthly rate. All prices are in Pakistani rupees.</p>@endif
