<x-layout :title="$invoice->number">
@php($base='/workspace/'.$tenant->id.'/invoices')
<div class="page paper-wrap">
<div class="doc-bar no-print"><a class="back" href="{{$base}}"><i data-lucide="arrow-left"></i>Invoices</a><button class="btn" id="print-invoice"><i data-lucide="printer"></i>Print / Save PDF</button></div>
<article class="panel bill">
<div class="bill-head">
<div class="actions">
@if($invoice->logo_attachment_id)<img class="logo" src="{{$base}}/{{$invoice->id}}/logo" alt="{{$invoice->business_name}} logo">@endif
<div><h3>{{$invoice->business_name}}</h3><p>{{implode(', ',array_filter([$invoice->business_address,$invoice->business_city]))}}</p>
<p>{{$invoice->business_phone}}</p><p>{{$invoice->business_email}}</p></div></div>
<div class="bill-id"><span class="eyebrow">{{$invoice->is_sample?'Sample invoice':'Invoice'}}</span><h2>{{$invoice->number}}</h2><p>Issued {{$invoice->issued_on}}</p></div>
</div>
@if($invoice->is_sample)<p class="notice sample-bill"><i data-lucide="info"></i>Local example only. No payment is due.</p>@endif
<div class="bill-meta"><div><small class="subtle">Bill to</small><h3>{{$invoice->customer}}</h3><p>{{$invoice->customer_phone}}</p></div>
@if($invoice->balance_minor!==null)<div style="text-align:right"><small class="subtle">Status</small><div style="margin-top:6px"><x-status :value="$invoice->paymentLabel(now($tenant->timezone)->toDateString())"/></div></div>@endif</div>
<table><thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Amount</th></tr></thead><tbody>
@foreach($invoice->items as $line)
<tr><td>{{$line->description}}@if($line->sku)<p>{{$line->sku}}</p>@endif</td><td>{{\App\Services\Inventory::display(\App\Services\Inventory::milli($line->quantity))}} {{$line->sale_unit}}</td><td>{{$invoice::amount($line->unit_price_minor)}}</td><td>{{$invoice::amount($line->total_minor)}}</td></tr>
@endforeach</tbody></table>
<div class="bill-total"><b>Total</b><strong>{{$invoice->currency}} {{$invoice::amount($invoice->total_minor)}}</strong></div>
@if($invoice->balance_minor!==null)
<div class="bill-balance"><b>Received {{$invoice::amount($invoice->total_minor-$invoice->balance_minor)}}</b><b>Balance {{$invoice::amount($invoice->balance_minor)}}</b>@if($invoice->due_on)<span>Due {{$invoice->due_on}}</span>@endif</div>
@endif
@if($invoice->footer)<p class="bill-footer" style="margin-top:20px">{{$invoice->footer}}</p>@endif
</article>
<div class="no-print stack" id="payments">
@can('collectPayments',$tenant)
<div class="between"><h2 style="font-size:var(--text-lg)">Payments</h2><a class="link" href="/workspace/{{$tenant->id}}/khata?samples={{(int)$invoice->is_sample}}">Customer khata <i data-lucide="arrow-right"></i></a></div>
@if(!$invoice->is_sample && $invoice->balance_minor>0 && \App\Services\LedgerAccess::visible($tenant))
@can('creditCustomer',$tenant)
@php($linked=\App\Models\LedgerEntry::whereInvoiceId($invoice->id)->first())
<a class="link" href="/workspace/{{$tenant->id}}/digital-khata/{{$linked?'account/'.$linked->account_id:'accounts/customer?invoice='.$invoice->id}}">{{$linked?'View linked account':'Reconcile outstanding balance with Digital Khata'}}</a>
@endcan
@endif
@if($invoice->balance_minor!==0 && (!$invoice->is_sample || config('business.local_market')))
<form class="panel stack" method="post" action="{{$base}}/{{$invoice->id}}/payments">@csrf
<input type="hidden" name="request_key" value="{{Str::uuid()}}">
<input type="hidden" name="expected" value="{{$invoice->balance_minor??'unknown'}}">
@include('invoices.collection',['bill'=>$invoice])
<div class="form-actions"><button class="btn">{{$invoice->is_sample?'Save practice entry':'Confirm payment status'}}</button></div>
</form>
@endif
@endcan
@if($payments->count())
<section class="panel sheet"><div class="scroll"><table><thead><tr><th>Received on</th><th>Method</th><th>Recorded by</th><th class="num">Received</th></tr></thead><tbody>
@foreach($payments as $payment)<tr><td>{{$payment->received_on}}</td><td>{{\App\Models\InvoicePayment::METHODS[$payment->method]}}</td><td>{{$payment->actor->name}}</td><td class="num"><b>{{$invoice::amount($payment->amount_minor)}}</b></td></tr>@endforeach
</tbody></table></div>@if($payments->hasPages())<div class="sheet-foot">{{$payments->links()}}</div>@endif</section>
@endif</div></div></x-layout>
