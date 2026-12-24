<x-layout title="Inventory">
@php($opening=$filter==='untracked'&&auth()->user()->can('updateProducts',$tenant)&&$items->count())
@php($base='/workspace/'.$tenant->id)
<div class="page">
<x-page-head title="Inventory" :eyebrow="$tenant->name.' · Stock control'" description="Live balances for every tracked product. Select a balance to see its history.">
@can('receiveStock',$tenant)<a class="btn soft" href="{{$base}}/receipts"><i data-lucide="scroll-text"></i>Delivery history</a><a class="btn" href="{{$base}}/receipts/new"><i data-lucide="truck"></i>Receive stock</a>@endcan</x-page-head>
<nav class="stock-tabs" aria-label="Stock status">
@foreach(['all'=>'All','low'=>'Low stock','out'=>'Sold out','review'=>'Date review','tracked'=>'Tracked','untracked'=>'Untracked'] as $key=>$label)
@if(isset($counts[$key]))<a href="?{{http_build_query(['filter'=>$key,'q'=>$term])}}" @if($filter===$key) aria-current="page" @endif>{{$label}} <b>{{$counts[$key]}}</b></a>@endif
@endforeach
</nav>
<section class="panel sheet">
<div class="sheet-tools"><form class="filters" role="search" style="flex:1"><input type="hidden" name="filter" value="{{$filter}}"><span class="input-icon" style="flex:1 1 240px;max-width:420px"><i data-lucide="search"></i><input aria-label="Search inventory" type="search" placeholder="Product name or code" name="q" value="{{$term}}" maxlength="150"></span><button class="btn soft">Search</button>@if(filled($term))<a class="btn ghost" href="{{$base}}/inventory">Clear</a>@endif</form></div>
<p class="sheet-note">{{match($filter){
'low'=>'Positive balances at or below the reorder level.',
'out'=>'Tracked products with a zero balance.',
'review'=>'Past dates and dates through '.$end.'. Includes untracked products. Check each date before selling.',
'untracked'=>'Set the actual opening count on each item to start tracking. Services can stay untracked.',
default=>'Select a balance to review its history. Receiving a delivery adds to the current count.'} }}</p>
@if($opening)
<form action="{{$base}}/inventory/opening" method="post">@csrf
<input type="hidden" name="version" value="{{$tenant->catalog_version}}">
<div class="sheet-tools"><p class="hint">Fill only the rows you counted. Zero means sold out. Saving fixes the selling unit.</p><button class="btn">Save opening counts</button></div>
@endif
<div class="scroll"><table><thead><tr><th>Product</th>@if($opening)<th>Opening count</th><th>Sale unit</th>@else<th>On hand</th>@endif<th class="num">Reorder level</th>@if($dateField)<th>{{$dateField->label}}</th>@endif<th class="num">Next step</th></tr></thead>
<tbody>@forelse($items as $item)
<tr><td><b>{{$item->name}}</b><p>{{$item->sku}}</p></td>
@if($opening)
<td><input class="opening-input" aria-label="Count for {{$item->name}}" name="counts[{{$item->id}}][quantity]" value="{{old('counts.'.$item->id.'.quantity')}}" type="number" min="0" step="0.001" max="999999999999.999" placeholder="Skip"></td>
<td>
@php($selectedUnit=old('counts.'.$item->id.'.unit',$item->sale_unit))
@if($unitField?->type==='select')
<select class="opening-input" aria-label="Unit for {{$item->name}}" name="counts[{{$item->id}}][unit]"><option value="">Choose</option>@foreach($unitField->choices as $choice)<option value="{{$choice}}" @selected($selectedUnit===$choice)>{{$choice}}</option>@endforeach</select>
@else
<input class="opening-input" aria-label="Unit for {{$item->name}}" name="counts[{{$item->id}}][unit]" value="{{$selectedUnit}}" maxlength="100">
@endif
</td>
@else
<td><a href="{{$base}}/catalog/{{$item->id}}/stock" @class(['balance','sold-out'=>$item->stock_milli===0,'untracked'=>$item->stock_milli===null,'low-balance'=>$item->low()])>{{$item->balance()}}{{$item->low()?' · Low':''}}</a></td>
@endif
<td class="num">{{$item->reorder_milli===null?'—':\App\Services\Inventory::display($item->reorder_milli).' '.$item->sale_unit}}</td>
@if($dateField)<td>{{$item->review_on??'—'}}
@if($item->review_on && $item->review_on<=$end)<p class="danger">{{$item->review_on<$today?'Past date':($item->review_on===$today?'Today':'Within 30 days')}}</p>@endif</td>@endif
<td class="num"><div class="row-actions">
@if($item->stock_milli!==null)@can('receiveStock',$tenant)<a class="link" href="{{$base}}/receipts/new?item={{$item->id}}"><i data-lucide="truck"></i>Receive</a>@endcan @endif
@can('updateProducts',$tenant)<a class="link" href="{{$base}}/catalog/{{$item->id}}/edit#new">{{$item->stock_milli===null&&!$opening?'Set opening count':'Edit'}}</a>@endcan
</div></td></tr>
@empty<tr><td colspan="5" class="empty-cell"><x-empty icon="boxes" title="No products in this view.">Choose another status or clear your search.</x-empty></td></tr>@endforelse</tbody></table></div>
@if($opening)<div class="sheet-tools" style="border-bottom:0;border-top:1px solid var(--line)"><span></span><button class="btn">Save counts on this page</button></div></form>@endif
@if($items->hasPages())<div class="sheet-foot">{{$items->links()}}</div>@endif</section></div></x-layout>
