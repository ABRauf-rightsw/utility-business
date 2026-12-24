<x-layout title="Product sales">
@php($base='/workspace/'.$tenant->id)
<div class="page">
<x-page-head title="Product sales" :eyebrow="$tenant->name" description="Quantities and revenue by product. Excludes sample invoices.">@can('viewInvoices',$tenant)<a class="btn soft" href="{{$base}}/invoices?{{http_build_query(['q'=>request('q'),'period'=>request('period','month')])}}"><i data-lucide="file-text"></i>Browse invoices</a>@endcan</x-page-head>
<section id="sales" class="stack" style="gap:var(--s-5);scroll-margin-top:84px">
<div class="metrics">
@foreach([['trending-up','Sales · '.$tenant->currency,\App\Models\Invoice::amount($totals->revenue),null],['file-text','Matching invoices',$totals->bills,null],['package','Out of stock',$out.' / '.$tracked,'danger']] as [$icon,$label,$value,$tone])
<x-stat :icon="$icon" :label="$label" :value="$value" :tone="$tone" :lead="$loop->first"/>
@endforeach</div>
<div class="panel sheet">
<div class="sheet-tools">@include('sales-filter',['target'=>$base.'/sales#sales','default'=>'month','placeholder'=>'Product name or code'])</div>
<div class="scroll"><table><thead><tr><th>Product</th><th class="num">Quantity sold</th><th class="num">Sales</th><th class="num">Invoices</th><th class="num">Current stock</th></tr></thead>
<tbody>@forelse($sales as $row)<tr><td><b>{{$row->product?->name??$row->label}}</b><p>{{$row->product?->sku}} {{$row->product?->trashed()?'· Deleted':''}}</p></td>
<td class="num"><b>{{\App\Services\Inventory::display($row->sold)}} {{$row->sale_unit}}</b></td><td class="num">{{$tenant->currency}} {{\App\Models\Invoice::amount($row->revenue)}}</td><td class="num">{{$row->bills}}</td>
<td class="num">@if($row->product)@can('viewProducts',$tenant)<a class="link" href="{{$base}}/catalog/{{$row->product_id}}/stock">{{$row->product->balance()}}</a>@else{{$row->product->balance()}}@endcan @else — @endif</td></tr>
@empty<tr><td colspan="5" class="empty-cell"><x-empty icon="chart-column" title="No sales for this selection.">Try a different period or issue an invoice.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($sales->hasPages())<div class="sheet-foot">{{$sales->links()}}</div>@endif</div>
</section></div></x-layout>
