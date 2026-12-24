<x-layout title="Platform console"><div class="page">
@php
$stats=['Pending'=>$counts['pending']??0,'Active'=>($counts['active']??0)-$expired,'Suspended'=>$counts['suspended']??0,'Expired'=>$expired];
$all=max(1,array_sum($stats));
@endphp
<section class="page-hero"><div><span class="eyebrow">Platform overview</span><h1>Business access</h1><p>Review applications and manage workspace access.</p></div>
<div class="actions">@can('billing')<a class="btn soft" href="/platform/subscriptions"><i data-lucide="receipt"></i>Subscription requests</a>@endcan
@can('publish')<a class="btn" href="/platform/posts/new"><i data-lucide="plus"></i>Write an article</a>@endcan</div></section>
<div class="metrics">@foreach($stats as $state=>$value)
<x-stat :icon="['inbox','badge-check','shield-check','calendar-days'][$loop->index]" :label="$state" :value="$value" :tone="['accent',null,'danger','neutral'][$loop->index]" :foot="round($value/$all*100).'% of workspaces'"/>
@endforeach</div>
<section class="panel stack"><div class="panel-title" style="margin:0"><div><span class="eyebrow">Distribution</span><h2>Workspace status</h2></div><span class="hint">{{array_sum($stats)}} businesses</span></div>
<div class="dist" role="img" aria-label="@foreach($stats as $state=>$value){{$state}} {{$value}}{{$loop->last?'':', '}}@endforeach">@foreach($stats as $state=>$value)@if($value)<i class="tone-{{Str::lower($state)}}" style="--v:{{round($value/$all*100,2)}}%"></i>@endif @endforeach</div>
<div class="legend">@foreach($stats as $state=>$value)<span class="tone-{{Str::lower($state)}}" style="background:none">{{$state}} · {{$value}}</span>@endforeach</div></section>
<section class="panel sheet" id="requests">
<div class="sheet-head"><div><h2 style="font-size:var(--text-md)">Applications</h2><p>Verified owners can be approved for a 14-day trial.</p></div><span class="pill count">{{$applications->total()}} total</span></div>
<form class="sheet-head" method="get" action="/platform#requests">
<label>Find a business<input type="search" name="search" maxlength="150" value="{{request('search')}}" placeholder="Business name or owner email"></label>
<div class="actions"><button class="btn soft sm">Search</button>@if(request()->filled('search'))<a class="link" href="/platform#requests">Clear</a>@endif</div>
</form>
<div class="records">
@forelse($applications as $m)
@php($tenant=$m->tenant)
<div class="record"><div class="record-main"><span class="chip-icon"><x-industry-icon :name="$tenant->industry"/></span><div><h3>{{$tenant->name}} <x-status :value="$tenant->state()"/></h3><p>{{$tenant->industry}} · {{$tenant->city}} · {{$m->user->email}}</p></div></div>
<form method="post" action="/platform/review/{{$tenant->id}}" class="actions">@csrf
@can('billing')
@if($m->enabled && $m->user->hasVerifiedEmail() && $tenant->status==='active')
<a class="btn soft sm" href="/platform/access/{{$tenant->id}}"><i data-lucide="calendar-days"></i>Manage access</a>
@endif
@endcan
@if(!$m->user->hasVerifiedEmail())<span class="pill" data-tone="info">Awaiting email verification</span>
@elseif($tenant->status==='pending')<button class="btn soft sm" name="decision" value="rejected">Reject</button><button class="btn sm" name="decision" value="active"><i data-lucide="check"></i>Approve 14 days</button>
@elseif($tenant->available())<button class="btn soft sm" name="decision" value="suspended">Suspend</button>
@elseif($tenant->status==='suspended' && $tenant->expires_at)<button class="btn sm" name="decision" value="active">{{$tenant->expires_at->isFuture()?'Resume':'Allow renewal'}}</button>@endif
</form></div>
@empty<x-empty icon="building-2" title="No applications yet.">New business registrations appear here for review.</x-empty>@endforelse
</div>
@if($applications->hasPages())<div class="sheet-foot">{{$applications->links()}}</div>@endif
</section>
@can('publish')
<section class="stack" id="pages"><div class="between"><div><span class="eyebrow">Content</span><h2 style="font-size:var(--text-lg)">Website pages</h2></div><a class="link" href="/platform/posts">Manage blog <i data-lucide="arrow-up-right"></i></a></div>
<div class="page-list">@foreach($pages as $page)<a href="/platform/pages/{{$page->slug}}"><span class="chip-icon" data-tone="neutral" style="width:30px;height:30px"><i data-lucide="file-text"></i></span><span>{{$page->title}}</span>@if($page->draft)<x-status value="Draft"/>@endif</a>@endforeach</div>{{$pages->links()}}</section>
@endcan
</div></x-layout>
