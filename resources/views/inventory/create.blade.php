<x-layout title="Receive stock">
@php($base='/workspace/'.$tenant->id)
<div class="page">
<x-page-head title="Receive stock" eyebrow="Goods received" description="Enter the quantity delivered for each product. It will be added to the existing balance. For a new batch with its own expiry date, use a separate product code." :back="$base.'/inventory'" backLabel="Inventory"/>
<form id="delivery" class="delivery-grid" method="post" action="{{$base}}/receipts">@csrf
<input type="hidden" name="request_key" value="{{old('request_key',Str::uuid())}}">
<section class="panel stack">
<div class="panel-title" style="margin:0"><h2>Find tracked products</h2></div>
<label class="input-icon"><i data-lucide="search"></i><input type="search" id="delivery-search" aria-label="Product or SKU" placeholder="Type a name or code" maxlength="150" autocomplete="off"></label>
<div id="delivery-results">
@foreach($products as $product)
<button class="pick-item" type="button" data-id="{{$product->id}}" data-name="{{$product->name}}" data-sku="{{$product->sku}}" data-unit="{{$product->sale_unit}}" data-balance="{{$product->balance()}}"><span><b>{{$product->name}}</b><small>{{$product->sku}} · {{$product->balance()}}</small></span><span>＋</span></button>
@endforeach</div>
<p role="status" id="delivery-status" class="hint">@if(!$products->count())Set an opening count in Inventory to receive deliveries.@endif</p>
<div class="between"><button class="btn ghost sm" type="button" id="delivery-back" disabled>Previous</button><button class="btn ghost sm" type="button" id="delivery-next" @disabled(!$products->hasMorePages())>Next</button></div>
</section>
<section class="panel stack">
<div class="panel-title" style="margin:0"><h2>Delivery details</h2></div>
<div class="editor-grid"><label>Supplier<input name="supplier" value="{{old('supplier')}}" maxlength="120" placeholder="Optional"></label>
<label>Delivery reference<input name="reference" value="{{old('reference')}}" maxlength="80" placeholder="Supplier slip number"></label></div>
<p class="hint">A supplier and slip number help prevent duplicate entries.</p>
<div id="delivery-cart">
@foreach($selected as $product)
<div class="delivery-row" data-id="{{$product->id}}"><label>{{$product->name}} · {{$product->sku}} · Received ({{$product->sale_unit}})<input type="number" min="0.001" max="999999999999.999" step="0.001" required name="quantities[{{$product->id}}]" value="{{old('quantities.'.$product->id)}}"></label><button type="button" class="link">Remove</button></div>
@endforeach</div>
<div id="delivery-empty"><x-empty icon="package-plus" title="No products added">Choose one or more products to start a delivery.</x-empty></div>
<div class="form-actions"><button id="post-receipt" class="btn">Save delivery</button></div>
</section></form></div></x-layout>
