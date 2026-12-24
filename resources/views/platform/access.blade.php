<x-layout title="Manage business access">
@php
$zone=$tenant->timezone;
$format=fn($date)=>$date?->timezone($zone)->format('d M Y, H:i T') ?? 'No expiry set';
$start=$tenant->available() ? $tenant->expires_at : now()->toImmutable();
@endphp
<div class="page medium">
<section class="page-hero">
<div><a class="link" href="/platform#requests"><i data-lucide="arrow-left"></i> Business access</a>
<h1>{{$tenant->name}}</h1><p>{{$tenant->industry}} · {{$tenant->city}} · {{$owner->email}}</p></div>
<x-status :value="$tenant->state()"/>
</section>
<section class="panel stack access-panel">
<div class="between"><div><span class="eyebrow">Access until</span><h2>{{$format($tenant->expires_at)}}</h2></div>
<span class="pill">Latest term · {{$lastPlan?->name ?? 'Trial'}}</span></div>
@if($pending)
<p>A transfer is awaiting verification. Review it before changing access.</p>
<a class="link" href="/platform/subscriptions">Review subscription requests <i data-lucide="arrow-right"></i></a>
@else
<form method="post" class="stack" action="/platform/access/{{$tenant->id}}">
@csrf
<input type="hidden" name="version" value="{{$version}}">
<fieldset class="stack">
<legend>Choose one access change</legend>
@if(!$tenant->available() || !$tenant->subscription_plan_id)
<label class="choice billing-option trial-option">
<span><input required type="radio" name="access" value="trial"> Reset trial · 14 days</span>
<span>Starts now and replaces the current expiry with {{$format(now()->addDays(14))}}.</span>
</label>
@else
<p class="hint">Trial reset is available after all subscription terms expire.</p>
@endif
<div><h2>Assign a subscription</h2>
<p class="hint">Starts {{$tenant->available()?'after existing access ends':'immediately'}}. This grants access without recording a payment.</p></div>
<div class="cards">
@forelse($plans as $plan)
<label class="choice billing-option">
<span><input required type="radio" name="access" value="{{$plan->option()}}"> {{$plan->name}}</span>
<strong>{{$plan->displayPrice()}}</strong>
<span>{{$plan->months}} {{Str::plural('month',$plan->months)}} of access</span>
<span class="term-end">Until {{$format($start->timezone($zone)->addMonthsNoOverflow($plan->months))}}</span>
</label>
@empty<p>No active subscription plans.</p>@endforelse
</div>
</fieldset>
<label>Reason for change (admin only)<textarea name="reason" maxlength="240" required rows="2" placeholder="Why are you granting this access?">{{old('reason')}}</textarea></label>
<label class="choice"><input required type="checkbox" name="confirm" value="1"> I confirm this change for {{$tenant->name}}.</label>
<div class="form-actions"><button class="btn" type="submit"><i data-lucide="check"></i>Apply access change</button><a class="link" href="/platform#requests">Cancel</a></div>
</form>
@endif
</section>
<section class="panel sheet">
<div class="sheet-head"><h2>Admin access history</h2><span class="pill count">{{$grants->total()}} changes</span></div>
<div class="timeline">
@forelse($grants as $grant)
<article>
<div class="between"><b>{{$grant->label}}</b><small>{{$grant->actor->name}} · {{$format($grant->created_at)}}</small></div>
<p>{{$format($grant->starts_at)}} – {{$format($grant->ends_at)}}</p>
<p class="hint">Previous expiry · {{$format($grant->previous_expiry)}}</p>
<p class="billing-detail">{{$grant->reason}}</p>
</article>
@empty<x-empty icon="calendar-days" title="No admin changes yet."/>@endforelse
</div>
@if($grants->hasPages())<div class="sheet-foot">{{$grants->links()}}</div>@endif
</section>
</div></x-layout>
