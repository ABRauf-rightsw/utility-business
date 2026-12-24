<x-layout title="Subscription"><div class="page medium">
<section class="page-hero"><div><span class="eyebrow">{{$tenant->name}} · {{$tenant->state()}}</span><h1>{{$tenant->available()?'Manage subscription':'Renew access'}}</h1>
<p>{{$tenant->available()?'New plans start after your current access ends.':'Business tools will unlock when a super admin verifies payment.'}} No automatic charges.</p></div>
<div class="actions"><a href="/dashboard" class="btn soft"><i data-lucide="store"></i>My businesses</a></div></section>
@if($pending)
<div class="panel"><x-empty icon="clock" title="Awaiting payment verification">Your transfer is under review. Please do not send another payment.</x-empty></div>
@elseif($accounts->isEmpty() || $plans->isEmpty())
<div class="panel"><x-empty icon="circle-alert" title="Transfers are unavailable">There are no receiving options available. Please <a class="link" href="/contact">contact support</a> before paying.</x-empty></div>
@else
<form method="post" class="steps">@csrf
<section class="panel step-card"><h2><span class="step-num">1</span>Choose a plan</h2>
<div class="cards">@foreach($plans as $plan)
<label class="choice billing-option"><span><input type="radio" name="plan" value="{{$plan->option()}}" required @checked(old('plan')===$plan->option())> {{$plan->name}}</span><strong>{{$plan->displayPrice()}}</strong><span>{{$plan->months}} {{Str::plural('month',$plan->months)}} of access</span></label>
@endforeach</div></section>
<section class="panel step-card"><h2><span class="step-num">2</span>Select the account and transfer the exact price</h2>
<div class="cards">@foreach($accounts as $account)
<label class="choice billing-option"><span><input type="radio" name="account" value="{{$account->option()}}" required @checked(old('account')===$account->option())> {{$account->provider}}</span><strong>{{$account->number}}</strong><span>{{$account->title}}</span></label>
@endforeach</div></section>
<section class="panel step-card">
<h2><span class="step-num">3</span>Submit the transfer for review</h2>
<p class="notice warn"><i data-lucide="shield-check"></i>Use the transaction ID from your bank or wallet. Never enter a password, OTP or PIN.</p>
<div class="editor-grid"><label>Transaction reference<input required name="reference" value="{{old('reference')}}" maxlength="80" autocomplete="off"></label>
<label>Transfer date in Pakistan<input type="date" name="paid_on" required max="{{now('Asia/Karachi')->toDateString()}}" value="{{old('paid_on',now('Asia/Karachi')->toDateString())}}"></label></div>
<div class="form-actions"><button class="btn large">Submit for verification <i data-lucide="send"></i></button></div></section>
</form>
@endif
@if($grants->count())
<section class="panel sheet"><div class="sheet-head"><h2>Access granted by admin</h2></div>
<div class="timeline">@foreach($grants as $grant)
<article><b>{{$grant->label}}</b><p>{{$grant->starts_at->timezone($tenant->timezone)->format('d M Y H:i')}} – {{$grant->ends_at->timezone($tenant->timezone)->format('d M Y H:i T')}}</p></article>
@endforeach</div>
@if($grants->hasPages())<div class="sheet-foot">{{$grants->links()}}</div>@endif</section>
@endif
<section class="panel sheet"><div class="sheet-head"><h2 style="font-size:var(--text-md)">Payment history</h2></div>
<div class="timeline">
@forelse($history as $row)
<article><div class="between"><b>{{$row->plan_name}} · PKR {{\App\Models\Invoice::amount($row->price_minor)}}</b><x-status :value="$row->status"/></div>
<p class="billing-detail">#{{$row->id}} · {{$row->paid_on}} · {{$row->destination}} · Ref {{$row->reference}}</p>
@if($row->ends_at)<p>Access from {{$row->starts_at->timezone($tenant->timezone)->format('d M Y H:i')}} to {{$row->ends_at->timezone($tenant->timezone)->format('d M Y H:i T')}}</p>@endif
@if($row->reason)<p>Review note — {{$row->reason}}</p>@endif
</article>
@empty<x-empty icon="receipt" title="No transfers submitted yet."/>@endforelse
</div>@if($history->hasPages())<div class="sheet-foot">{{$history->links()}}</div>@endif</section>
</div></x-layout>
