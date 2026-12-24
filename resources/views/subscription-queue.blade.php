<x-layout title="Subscription requests"><div class="page">
<section class="page-hero"><div><span class="eyebrow">Super Admin · Billing</span><h1>Subscription requests</h1><p>Check the receiving account statement against each transfer before activating access.</p></div>
<div class="actions"><a class="btn soft" href="/platform/payment-accounts"><i data-lucide="landmark"></i>Payment accounts</a></div></section>
<nav class="segmented" aria-label="Request status">@foreach(['pending','approved','rejected'] as $tab)<a href="?status={{$tab}}" @if($status===$tab) aria-current="page" @endif>{{ucfirst($tab)}}@if($status===$tab)<span class="pill count">{{$history->total()}}</span>@endif</a>@endforeach</nav>
@forelse($history as $row)
<article class="panel stack billing-detail">
<div class="between" style="align-items:flex-start"><div class="record-main" style="flex:1 1 auto"><span class="chip-icon" data-tone="accent"><i data-lucide="receipt"></i></span><div><span class="eyebrow">Request #{{$row->id}} · {{$row->created_at->timezone('Asia/Karachi')->format('d M Y H:i T')}}</span><h2 style="font-size:var(--text-lg)">{{$row->tenant->name}}</h2><p class="hint">{{$row->requester->email}} · Business {{$row->tenant->state()}}</p></div></div>
<div style="text-align:right"><span class="hint">{{$row->plan_name}}</span><div class="stat-value">PKR {{\App\Models\Invoice::amount($row->price_minor)}}</div></div></div>
<dl class="biz-meta" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))"><div><dt>Receiving account</dt><dd>{{$row->destination}}</dd></div><div><dt>Transfer date & reference</dt><dd>{{$row->paid_on}} · {{$row->reference}}</dd></div></dl>
@if($row->status==='pending')
<div class="split">
@if($row->tenant->status==='active')
<form class="stack" action="/platform/subscriptions/{{$row->id}}" method="post">@csrf
<label>Amount received in PKR<input type="number" name="amount" min="0.01" step="0.01" required inputmode="decimal"></label>
<label><input name="confirmed" type="checkbox" required value="1"> I verified this credit and reference on the statement.</label>
<button class="btn" name="decision" value="approved"><i data-lucide="badge-check"></i>Approve subscription</button>
</form>@else<p class="notice warn"><i data-lucide="triangle-alert"></i>Approval blocked while business is suspended.</p>@endif
<form class="stack" action="/platform/subscriptions/{{$row->id}}" method="post">@csrf
<label>Reason visible to the owner<input name="reason" required maxlength="240" placeholder="For example: reference not found on statement"></label>
<button class="btn soft" name="decision" value="rejected">Reject transfer</button></form></div>
@else
<p class="notice {{$row->status==='approved'?'success':'error'}}"><i data-lucide="{{$row->status==='approved'?'circle-check':'circle-alert'}}"></i>Reviewed by administrator #{{$row->reviewed_by}} · {{$row->reviewed_at->timezone('Asia/Karachi')->format('d M Y H:i T')}} · {{$row->reason ?? 'Access until '.$row->ends_at?->timezone('Asia/Karachi')->format('d M Y H:i T')}}</p>
@endif
</article>@empty<div class="panel"><x-empty icon="receipt" title="No {{$status}} requests.">Owner transfer submissions appear here for verification.</x-empty></div>@endforelse
{{$history->links()}}</div></x-layout>
