<x-layout title="My businesses"><div class="page">
<section class="page-hero"><div><span class="eyebrow">My businesses</span><h1>Welcome, {{auth()->user()->name}}</h1><p>Choose a workspace or check your application.</p></div>
<div class="actions">@can('platform')<a class="btn soft" href="/platform"><i data-lucide="gauge"></i>Platform console</a>@endcan</div></section>
<div class="biz-grid">@forelse($memberships as $membership)
@php($tenant=$membership->tenant)
<article class="panel biz">
<div class="biz-head"><span class="chip-icon"><x-industry-icon :name="$tenant->industry"/></span><div><span class="eyebrow">{{$membership->role}}</span><h2>{{$tenant->name}}</h2><p class="hint">{{$tenant->industry}} · {{$tenant->city}}</p></div><x-status :value="$tenant->state()"/></div>
<dl class="biz-meta"><div><dt>Access</dt><dd>{{$tenant->subscription_plan_id?'Subscription':'Trial'}}</dd></div>
<div><dt>{{$tenant->expires_at?($tenant->available()?'Ends':'Ended'):'Status'}}</dt><dd>@if($tenant->expires_at){{$tenant->expires_at->timezone($tenant->timezone)->format('d M Y, H:i T')}}@else{{$tenant->status==='pending'?'Awaiting review':ucfirst($tenant->state())}}@endif</dd></div></dl>
<div class="actions">
@if($membership->role==='owner' && $tenant->status==='active')
<a href="/workspace/{{$tenant->id}}/subscription" class="btn {{$tenant->available()?'soft':''}}">{{$tenant->available()?'Manage subscription':'Renew access'}}</a>
@endif
@if($tenant->available())<a class="btn" href="/workspace/{{$tenant->id}}">Open workspace <i data-lucide="arrow-right" class="arrow"></i></a>@elseif($tenant->status==='pending')<p class="notice warn" style="width:100%"><i data-lucide="clock"></i>Awaiting administrator review.</p>@endif
</div></article>
@empty<div class="panel" style="grid-column:1/-1"><x-empty icon="store" title="No business memberships.">Register a business to request a workspace.</x-empty></div>@endforelse</div>
{{$memberships->links()}}</div></x-layout>
