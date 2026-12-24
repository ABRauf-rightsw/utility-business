@php
$fixed=$account??null;
$src=$source??null;
$available=isset($side)?[$side]:($fixed?[$fixed->side]:$sides);
@endphp
<dialog id="quick-khata" class="dk-modal" aria-label="Record transaction">
<form class="stack" action="{{$base}}/entries" method="post" enctype="multipart/form-data" data-quick data-endpoint="{{$base}}/lookup" data-currency="{{$tenant->currency}}" data-policy="{{$tenant->ledger_preferences['policy']??'warn'}}">@csrf
<div class="between"><h2>Record transaction</h2><button type="button" class="btn soft" data-close>Close</button></div>
<input type="hidden" name="request_key" value="{{Str::uuid()}}">
<input type="hidden" name="expected" value="{{$fixed?->balance}}">
<input type="hidden" name="account" value="{{$fixed?->id}}">
@if($fixed)<h3>{{$fixed->name}}</h3>
@else
<label>Account type<select data-side>@foreach($available as $s)<option value="{{$s}}">{{ucfirst($s)}}</option>@endforeach</select></label>
<label>Find account<input type="search" data-find placeholder="Name or mobile" autocomplete="off"></label>
<div data-matches></div><p data-chosen aria-live="polite"></p>
@endif
<div class="dk-grid">
<label>Entry<select name="kind" required>
@foreach($available as $s)
@can('credit'.ucfirst($s),$tenant)<option data-for="{{$s}}" value="credit">{{$s==='customer'?'Credit sale · Udhaar':'Credit purchase'}}</option>@endcan
@can('pay'.ucfirst($s),$tenant)<option data-for="{{$s}}" value="payment">{{$s==='customer'?'Receive payment · Jama':'Pay vendor'}}</option>@endcan
@endforeach
@can('ledgerAdjust',$tenant)
@foreach(array_slice(\App\Services\Ledger::TYPES,2) as $key=>$label)<option value="{{$key}}">{{$label}} · {{in_array($key,['increase','refund'])?'increase':'decrease'}}</option>@endforeach
@endcan
</select></label>
<label>Amount · {{$tenant->currency}}<input name="amount" required inputmode="decimal" placeholder="0.00" pattern="[0-9]{1,12}(\.[0-9]{1,2})?" @if($src instanceof \App\Models\Invoice) readonly value="{{str_replace(',','',\App\Models\Invoice::amount($src->balance_minor))}}" @endif></label>
<label>Transaction date<input type="date" max="{{$today}}" name="posted_on" value="{{$src instanceof \App\Models\Invoice?$src->issued_on:$today}}" required></label>
<label data-kind="positive">Due date<input type="date" name="due_on" value="{{$src?->due_on}}"></label>
<label data-kind="payment">Payment method<select name="method">@foreach(\App\Models\InvoicePayment::METHODS as $key=>$label)<option value="{{$key}}">{{$label}}</option>@endforeach</select></label>
<label>Reference<input name="reference" maxlength="100"></label>
</div>
@if($src)<input type="hidden" name="{{$side==='customer'?'invoice_id':'receipt_id'}}" value="{{$src->id}}"><label class="choice"><input type="checkbox" name="confirmed" value="1" required>I checked the account and source amount. Record this balance once without changing inventory.</label>@endif
<label>Description<input name="description" maxlength="500" value="{{$src?'Reconciled '.$side.' balance':''}}"></label>
<label data-kind="adjustment">Adjustment reason<input name="reason" maxlength="500"></label>
@if(isset($open) && $open->count())
<details data-kind="payment"><summary>Allocate payment manually</summary>
<p>Leave blank for oldest outstanding first. Any remainder follows that order, then becomes an advance.</p>
@foreach($open as $charge)<label>#{{$charge->id}} · {{$charge->reference}} · {{\App\Services\Ledger::amount($charge->residual)}} left<input name="allocations[{{$charge->id}}]" inputmode="decimal"></label>@endforeach
</details>
@endif
<details><summary>Notes and supporting image</summary><label>Notes<textarea name="notes" maxlength="1500"></textarea></label><label>Private JPG, PNG or WebP<input type="file" name="evidence" accept="image/jpeg,image/png,image/webp"></label></details>
<div class="dk-preview" data-current="{{$fixed?->balance}}" data-limit="{{$fixed?->limit_minor}}" aria-live="polite">Choose an account to see the new balance.</div>
<label hidden data-override>Credit limit override reason<input name="override_reason" maxlength="500"></label>
<button class="btn" type="submit">Confirm transaction</button>
</form></dialog>
