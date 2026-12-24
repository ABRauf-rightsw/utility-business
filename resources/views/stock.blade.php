<x-layout title="Stock history">
@php($base='/workspace/'.$tenant->id)
<div class="page">
<x-page-head :title="$product->name" :eyebrow="$product->sku.' · '.($product->trashed()?'Deleted':'Stock history')" :back="$base.'/catalog'" backLabel="Products">
<span class="balance {{$product->stock_milli===null?'untracked':($product->stock_milli===0?'sold-out':'')}}" style="height:36px;font-size:var(--text-sm)">{{$product->balance()}}</span>
@if(!$product->trashed() && $product->stock_milli!==null)@can('receiveStock',$tenant)<a class="btn" href="{{$base}}/receipts/new?item={{$product->id}}"><i data-lucide="truck"></i>Receive stock</a>@endcan @endif
</x-page-head>
<section class="panel sheet"><div class="scroll"><table><thead><tr><th>Date</th><th>Event</th><th>Recorded by</th><th class="num">Change</th><th class="num">Balance</th></tr></thead>
<tbody>@forelse($entries as $entry)<tr><td>{{$entry->created_at->timezone($tenant->timezone)->format('d M Y, H:i')}}</td>
<td>{{ucfirst($entry->reason)}} @if($entry->invoice && auth()->user()->can('viewInvoices',$tenant))<a class="link" href="{{$base}}/invoices/{{$entry->invoice_id}}">{{$entry->invoice->number}}</a>@endif
@if($entry->receipt_id)@can('receiveStock',$tenant)<a class="link" href="{{$base}}/receipts/{{$entry->receipt_id}}">{{$entry->receipt->number()}}</a>@endcan @endif</td>
<td>{{$entry->actor?->name??'Opening import'}}</td>
<td class="num"><b style="color:{{$entry->delta_milli<0?'var(--danger)':'var(--success)'}}">{{\App\Services\Inventory::display($entry->delta_milli)}} {{$entry->sale_unit}}</b></td><td class="num">{{\App\Services\Inventory::display($entry->balance_milli)}} {{$entry->sale_unit}}</td></tr>
@empty<tr><td colspan="5" class="empty-cell"><x-empty icon="boxes" title="No stock movements yet">Set an opening stock count in Edit item to start tracking.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($entries->hasPages())<div class="sheet-foot">{{$entries->links()}}</div>@endif</section></div></x-layout>
