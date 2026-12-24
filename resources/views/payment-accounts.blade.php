<x-layout title="Payment accounts"><div class="page">
<section class="page-hero"><div><span class="eyebrow">Super Admin · Billing</span><h1>Payment accounts</h1><p>Only enabled accounts appear to approved business owners. Check the details before enabling transfers.</p></div>
<div class="actions"><a class="btn soft" href="/platform/subscriptions"><i data-lucide="receipt"></i>Review transfers</a></div></section>
<div class="cards">@foreach($accounts as $account)
<form class="panel stack" method="post" action="/platform/payment-accounts/{{$account->id}}">@csrf
<div class="between"><div class="person"><span class="chip-icon" @if(!$account->active) data-tone="neutral" @endif><i data-lucide="{{$account->provider==='Meezan Bank'?'landmark':'wallet'}}"></i></span><h2 style="font-size:var(--text-md)">{{$account->provider}}</h2></div><x-status :value="$account->active?'Enabled':'Hidden'"/></div>
<label>Account title<input name="title" value="{{$account->title}}" maxlength="100" required></label>
<label>Receiving number {{$account->provider==='Meezan Bank'?'or IBAN':''}}<input name="number" value="{{$account->number}}" required maxlength="42" autocomplete="off"></label>
<label><input type="checkbox" name="active" value="1" @checked($account->active)> Enable transfers</label>
<button class="btn">Save {{$account->provider}}</button>
</form>@endforeach</div>
<p class="notice warn"><i data-lucide="shield-check"></i>Enter receiving details only. Never enter account passwords, PINs or OTPs.</p>
</div></x-layout>
