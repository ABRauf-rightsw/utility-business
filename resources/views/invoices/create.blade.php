<x-layout title="New invoice">
@php($base='/workspace/'.$tenant->id)
<div class="page medium">
<x-page-head title="New invoice" eyebrow="Billing" :back="$base.'/invoices'" backLabel="Invoices"/>
<section class="panel invoice-head">
<div class="actions">@if($tenant->logo)<img class="logo" src="{{$base}}/logo" alt="Business logo">@else<span class="chip-icon" style="width:52px;height:52px"><i data-lucide="store"></i></span>@endif
<div><h2 style="font-size:var(--text-md)">{{$tenant->name}}</h2><p>{{implode(' · ',array_filter([$tenant->address,$tenant->city,$tenant->phone,$tenant->contact_email]))}}</p></div></div>
@can('manage',$tenant)<a class="link" href="{{$base}}/profile"><i data-lucide="pencil"></i>Edit branding</a>@endcan</section>
<form class="panel stack" id="invoice-form" action="{{$base}}/invoices" method="post">@csrf
<input type="hidden" name="request_key" value="{{old('request_key',Str::uuid())}}">
<div class="form-section"><h2 style="font-size:var(--text-md)">Customer</h2>
<div class="editor-grid"><label>Customer<input name="customer" maxlength="150" required value="{{old('customer','Walk-in customer')}}" autocomplete="off"></label><label>Customer phone<input name="customer_phone" maxlength="32" value="{{old('customer_phone')}}" type="tel" autocomplete="off"></label></div></div>
<div class="form-section"><div><h2 style="font-size:var(--text-md)">Invoice items</h2>
<p class="hint" style="margin-top:4px">@can('createProducts',$tenant)Search by name or code, or type a new item. New names are saved as custom products when you issue the invoice.@else Choose an existing item by name or code. Only catalog products can be invoiced with your access.@endcan</p></div>
<template id="initial-items">@foreach($products as $product)<span data-id="{{$product->id}}" data-name="{{$product->name}}" data-sku="{{$product->sku}}" data-unit="{{$product->sale_unit}}" data-balance="{{$product->balance()}}" data-price="{{$price?($product->attributes[$price]??''):''}}"></span>@endforeach</template>
<div id="invoice-lines" data-custom="{{auth()->user()->can('createProducts',$tenant)?1:0}}" data-more="{{$products->hasMorePages()?1:0}}">
@foreach(old('items',[[]]) as $i=>$row)
<div class="invoice-line">
<div class="picker"><label>{{auth()->user()->can('createProducts',$tenant)?'Product or custom item':'Catalog item'}}<input class="lookup" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" placeholder="Search or type an item" data-field="description" name="items[{{$i}}][description]" maxlength="150" required value="{{$row['description']??''}}"></label>
<input type="hidden" data-field="product_id" name="items[{{$i}}][product_id]" value="{{$row['product_id']??''}}">
<div class="matches" role="listbox" hidden></div></div>
<label>Quantity <span class="unit"></span><input name="items[{{$i}}][quantity]" data-field="quantity" type="number" min="0.001" step="0.001" max="100000" required value="{{$row['quantity']??1}}" inputmode="decimal"></label>
<label>Unit price ({{$tenant->currency}})<input name="items[{{$i}}][price]" data-field="price" type="number" min="0" max="999999999.99" step="0.01" required value="{{$row['price']??''}}" inputmode="decimal"></label>
<button class="link remove-line" type="button">Remove</button>
</div>
@endforeach
</div>
<div class="total-bar"><button type="button" class="btn soft" id="add-line">+ Add item</button><div class="total"><small>Estimated total</small><strong id="estimate" data-currency="{{$tenant->currency}}" aria-live="polite"></strong></div></div>
<p class="notice warn"><i data-lucide="info"></i>Issued invoices keep this branding and cannot be edited. Issuing deducts tracked quantities immediately.</p>
</div>
@can('collectPayments',$tenant)
<div class="form-section">@include('invoices.collection',['bill'=>null])</div>
@endcan
<div class="form-actions"><a class="btn ghost" href="{{$base}}/invoices">Cancel</a><button class="btn large">Issue invoice <i data-lucide="arrow-right" class="arrow"></i></button></div></form></div></x-layout>
