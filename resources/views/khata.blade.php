<x-layout title="Customer khata">
@php
$root='/workspace/'.$tenant->id;
$base=$root.'/khata';
$money=fn($n)=>$tenant->currency.' '.\App\Models\Invoice::amount($n);
@endphp
<div class="page">
<x-page-head title="Customer khata" :eyebrow="$tenant->name.' · Customer accounts'" description="Outstanding credit, overdue balances and the day's collections.">
@if(\App\Services\LedgerAccess::visible($tenant))<a class="btn soft" href="{{$root}}/digital-khata">Digital Khata</a>@endif
@if($demo)<a class="btn soft" href="{{$base}}?samples={{(int)!$sample}}"><i data-lucide="layers"></i>{{$sample?'Business records':'Sample records'}}</a>@endif
@can('issueInvoices',$tenant)<a class="btn" href="{{$root}}/invoices/new"><i data-lucide="plus"></i>New invoice</a>@endcan
</x-page-head>
@if($sample)<div class="notice warn" role="note"><i data-lucide="info"></i>Practice ledger · Sample invoices only. These amounts are excluded from business totals.</div>@endif
<div class="balance-tiles">
@foreach(['Outstanding'=>$totals->outstanding,'Overdue'=>$totals->overdue,'Collected · '.$day=>$received] as $label=>$value)
<x-stat :icon="['wallet','clock','hand-coins'][$loop->index]" :label="$label" :value="$money($value)" :tone="[null,'danger','accent'][$loop->index]" :lead="$loop->first"/>
@endforeach</div>
<form class="panel collections" method="get">
<input type="hidden" name="samples" value="{{(int)$sample}}"><input type="hidden" name="view" value="collections">
<div><h2 style="font-size:var(--text-md)">Daily collections</h2><div class="methods">@forelse($methods as $key=>$amount)<span>{{\App\Models\InvoicePayment::METHODS[$key]}} · {{$money($amount)}}</span>@empty<p class="hint">No payments recorded on this date.</p>@endforelse</div></div>
<div class="actions"><input name="day" type="date" aria-label="Collection date" value="{{$day}}" required><button class="btn soft">View day</button></div>
</form>
<section class="panel sheet" id="ledger">
<div class="sheet-tools">
<nav class="ledger-tabs" aria-label="Ledger view">@foreach(['open'=>'Outstanding','overdue'=>'Overdue','unknown'=>'Unclassified','paid'=>'Paid','collections'=>'Collections'] as $key=>$label)
<a class="{{$view===$key?'selected':''}}" @if($view===$key) aria-current="page" @endif href="{{request()->fullUrlWithQuery(['view'=>$key,'page'=>null])}}#ledger">{{$label}}</a>
@endforeach</nav>
<form class="filters ledger-search" method="get" action="{{$base}}#ledger" role="search">
<input type="hidden" name="view" value="{{$view}}"><input type="hidden" name="samples" value="{{(int)$sample}}"><input type="hidden" name="day" value="{{$day}}">
<span class="input-icon" style="flex:1 1 220px"><i data-lucide="search"></i><input type="search" aria-label="Find customer" name="q" placeholder="Customer, phone or invoice" value="{{$term}}" maxlength="100"></span><button class="btn soft">Search</button>
@can('manage',$tenant)<a class="btn ghost" href="{{request()->fullUrlWithQuery(['export'=>1,'page'=>null])}}" download><i data-lucide="file-text"></i>Download filtered CSV</a>@endcan
</form></div>
<p class="sheet-note">{{$rows->total()}} records · Totals above cover the full ledger before search.@if($subtotal!==null) <b class="num">{{$view==='collections'?'Matching collected':'Matching balance'}} {{$money($subtotal)}}</b>@endif</p>
<div class="scroll"><table class="khata-table"><thead><tr><th>Customer</th><th>Invoice</th><th>{{$view==='collections'?'Received via':'Status'}}</th><th>{{$view==='collections'?'Received by':'Due date'}}</th><th class="num">{{$view==='collections'?'Collected':'Balance'}}</th><th class="num"><span class="sr-only">Open</span></th></tr></thead>
<tbody>@forelse($rows as $row)
@php($bill=$view==='collections'?$row->invoice:$row)
<tr><td><b>{{$bill->customer}}</b><p>{{$bill->customer_phone}}</p></td><td>{{$bill->number}}<p>{{$bill->issued_on}}</p></td>
@if($view==='collections')<td>{{\App\Models\InvoicePayment::METHODS[$row->method]}}</td><td>{{$row->actor->name}}</td><td class="num"><b>{{$money($row->amount_minor)}}</b></td>
@else<td><x-status :value="$bill->paymentLabel($today)"/></td><td>{{$bill->due_on??'—'}}</td><td class="num"><b>{{$bill->balance_minor===null?'—':$money($bill->balance_minor)}}</b><p>of {{$money($bill->total_minor)}}</p></td>@endif
<td class="num"><a class="btn soft sm" href="{{$root}}/invoices/{{$bill->id}}#payments">Open</a></td></tr>
@empty<tr><td colspan="6" class="empty-cell"><x-empty icon="hand-coins" title="No matching records.">Check Unclassified for invoices without a payment status.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($rows->hasPages())<div class="sheet-foot">{{$rows->links()}}</div>@endif</section></div></x-layout>
