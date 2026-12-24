<x-layout :title="$receipt->number()">
@php($base='/workspace/'.$tenant->id)
<div class="page paper-wrap">
<div class="doc-bar no-print"><a href="{{$base}}/receipts" class="back"><i data-lucide="arrow-left"></i>Deliveries</a><div class="actions"><a class="btn soft" href="{{$base}}/inventory"><i data-lucide="boxes"></i>View inventory</a><button class="btn" id="print-invoice"><i data-lucide="printer"></i>Print / Save PDF</button></div></div>
@if(\App\Services\LedgerAccess::visible($tenant))@can('creditVendor',$tenant)
<a class="link no-print" href="{{$base}}/digital-khata/accounts/vendor?delivery={{$receipt->id}}">Reconcile credit purchase in Digital Khata</a>
@endcan @endif
<article class="panel bill">
<div class="bill-head"><div><span class="eyebrow">{{$tenant->name}} · Goods received</span><h2 style="margin-top:8px">{{$receipt->number()}}</h2></div>
<div class="bill-id"><small class="subtle">Received</small><b>{{$receipt->created_at->timezone($tenant->timezone)->format('d M Y, H:i T')}}</b><p>Recorded by {{$receipt->actor->name}}</p></div></div>
<div class="bill-meta"><div><small class="subtle">Supplier</small><h3>{{$receipt->supplier??'Supplier unspecified'}}</h3></div><div style="text-align:right"><small class="subtle">Reference</small><h3>{{$receipt->reference??'—'}}</h3></div></div>
<div class="scroll"><table><thead><tr><th>Product</th><th>Before</th><th>Received</th><th>After</th></tr></thead><tbody>
@foreach($receipt->movements as $row)<tr><td><a class="link" href="{{$base}}/catalog/{{$row->product_id}}/stock">{{$row->item_name}}</a><p>{{$row->item_code}}</p></td>
@foreach([$row->balance_milli-$row->delta_milli,$row->delta_milli,$row->balance_milli] as $qty)<td>{{\App\Services\Inventory::display($qty)}} {{$row->sale_unit}}</td>@endforeach</tr>@endforeach
</tbody></table></div></article></div></x-layout>
