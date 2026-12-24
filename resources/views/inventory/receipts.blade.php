<x-layout title="Deliveries">
@php($base='/workspace/'.$tenant->id)
<div class="page">
<x-page-head title="Deliveries" :eyebrow="$tenant->name" description="Goods received notes with the stock each delivery added."><a class="btn" href="{{$base}}/receipts/new"><i data-lucide="plus"></i>Receive stock</a></x-page-head>
<section class="panel sheet"><div class="sheet-tools"><form class="filters" role="search" style="flex:1"><span class="input-icon" style="flex:1 1 240px;max-width:460px"><i data-lucide="search"></i><input name="q" type="search" aria-label="Find deliveries" placeholder="Supplier, reference, product or SKU" maxlength="120" value="{{$term}}"></span><button class="btn soft">Find</button>@if(filled($term))<a class="btn ghost" href="{{$base}}/receipts">Clear</a>@endif</form></div>
<div class="scroll"><table><thead><tr><th>Receipt</th><th>Received</th><th>Supplier</th><th>Reference</th><th class="num">Products</th><th>Recorded by</th></tr></thead>
<tbody>@forelse($receipts as $receipt)<tr><td><a class="link" href="{{$base}}/receipts/{{$receipt->id}}">{{$receipt->number()}}</a></td><td>{{$receipt->created_at->timezone($tenant->timezone)->format('d M Y, H:i')}}</td><td>{{$receipt->supplier??'—'}}</td><td>{{$receipt->reference??'—'}}</td><td class="num">{{$receipt->movements_count}}</td><td>{{$receipt->actor->name}}</td></tr>
@empty<tr><td colspan="6" class="empty-cell"><x-empty icon="truck" title="No deliveries to show.">Received stock appears here with its supplier reference.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($receipts->hasPages())<div class="sheet-foot">{{$receipts->links()}}</div>@endif</section></div></x-layout>
