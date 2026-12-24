<x-layout title="Invoices">
@php($base='/workspace/'.$tenant->id.'/invoices')
<div class="page">
<x-page-head title="Invoices" :eyebrow="$tenant->name" description="Issued bills with their payment status. Open one to print or record a payment." :count="$invoices->total()">@can('issueInvoices',$tenant)<a class="btn" href="{{$base}}/new"><i data-lucide="plus"></i>New invoice</a>@endcan</x-page-head>
<section class="panel sheet">
<div class="sheet-tools">@include('sales-filter',['target'=>$base,'placeholder'=>'Invoice, customer, phone or item','default'=>'all'])</div>
<div class="scroll"><table><thead><tr><th>Invoice</th><th>Issued</th><th>Customer</th><th class="num">Total</th><th>Payment</th><th class="num"><span class="sr-only">Actions</span></th></tr></thead>
<tbody>@forelse($invoices as $invoice)
<tr><td><a class="link" href="{{$base}}/{{$invoice->id}}">{{$invoice->number}}</a></td><td>{{$invoice->issued_on}}</td><td><span class="cell-clip">{{$invoice->customer}}</span></td><td class="num"><b>{{$invoice->currency}} {{$invoice::amount($invoice->total_minor)}}</b></td><td><x-status :value="($invoice->is_sample?'Sample · ':'').$invoice->paymentLabel(now($tenant->timezone)->toDateString())" :tone="$invoice->is_sample?'info':null"/></td><td class="num"><a class="btn soft sm" href="{{$base}}/{{$invoice->id}}"><i data-lucide="printer"></i>View &amp; print</a></td></tr>
@empty<tr><td colspan="6" class="empty-cell"><x-empty icon="file-text" title="No invoices match this view.">Change the period or search terms.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($invoices->hasPages())<div class="sheet-foot">{{$invoices->links()}}</div>@endif</section></div></x-layout>
