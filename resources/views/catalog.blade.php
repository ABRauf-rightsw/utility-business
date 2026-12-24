<x-layout :title="$settings['title']">
@php
$base='/workspace/'.$tenant->id;
$query=http_build_query(array_filter(['q'=>$search,'page'=>$products->currentPage()>1?$products->currentPage():null],fn($v)=>$v!==''&&$v!==null));
$suffix=$query?'?'.$query:'';
$list=$base.'/catalog'.$suffix;
@endphp
<div class="page">
<x-page-head :title="$settings['title']" :eyebrow="$tenant->name.' · '.$tenant->industry" :count="$products->total()">
@can('manage',$tenant)<a class="btn soft" href="#fields"><i data-lucide="columns-3"></i>Manage fields &amp; columns</a>@endcan
@can('createProducts',$tenant)<a class="btn" href="{{$list}}#new"><i data-lucide="plus"></i>Add item</a>@endcan
</x-page-head>
<section class="panel sheet" id="catalog-table">
<div class="sheet-tools"><form class="filters" action="{{$base}}/catalog" role="search" style="flex:1"><span class="input-icon" style="flex:1 1 240px;max-width:420px"><i data-lucide="search"></i><input type="search" aria-label="Search catalog" placeholder="Product name or code" name="q" maxlength="150" value="{{$search}}"></span><button class="btn soft">Find</button>@if(filled($search))<a class="btn ghost" href="{{$base}}/catalog">Clear</a>@endif</form></div>
<div class="scroll"><table><thead><tr><th>{{$settings['name']}}</th>@if($settings['manual_code'])<th>{{$settings['sku']}}</th>@endif
@foreach($fields->where('visible',true)->reject(fn($f)=>$f->id===$stock?->id) as $f)<th>{{$f->label}}</th>@endforeach
@if(!$stock||$stock->visible)<th>{{$stock?->label??'Stock'}}</th>@endif<th class="num">Action</th></tr></thead>
<tbody>@forelse($products as $product)<tr id="product-{{$product->id}}"><td><div class="person">@if($settings['photo'] && $product->image)<img class="thumb" src="{{$base}}/products/{{$product->id}}/image" alt="" loading="lazy" width="40" height="40">@endif<div><b>{{$product->name}}</b>@if($product->source==="invoice")<p><span class="tag-soft">Custom</span> {{$product->created_at->timezone($tenant->timezone)->format("d M Y")}}</p>@endif</div></div></td>
@if($settings['manual_code'])<td><code class="subtle">{{$product->sku}}</code></td>@endif
@foreach($fields->where('visible',true)->reject(fn($f)=>$f->id===$stock?->id) as $f)<td><span class="cell-clip" title="{{(string)($product->attributes[$f->key()]??'')}}">{{Str::limit((string)($product->attributes[$f->key()]??'—'),70)}}</span></td>@endforeach
@if(!$stock||$stock->visible)<td><a @class(['balance','untracked'=>$product->stock_milli===null,'sold-out'=>$product->stock_milli===0,'low-balance'=>$product->low()]) href="{{$base}}/catalog/{{$product->id}}/stock" title="View stock history">{{$product->balance()}}</a></td>@endif
<td class="num"><div class="row-actions">@can('updateProducts',$tenant)<a class="link" href="{{$base}}/catalog/{{$product->id}}/edit{{$suffix}}#new"><i data-lucide="pencil"></i>Edit</a>@endcan
@can('deleteProducts',$tenant)<button type="button" class="danger" data-remove="{{$base}}/catalog/{{$product->id}}{{$suffix}}" data-label="{{$product->name}}">Delete</button>@endcan</div></td></tr>
@empty<tr><td colspan="{{$fields->count()+3}}" class="empty-cell"><x-empty icon="package" title="No matching items.">{{filled($search)?'Try a different name or code.':'Products you save appear here.'}}</x-empty></td></tr>@endforelse</tbody></table></div>
@if($products->hasPages())<div class="sheet-foot">{{$products->links()}}</div>@endif</section>

<dialog class="modal" id="item-modal" aria-labelledby="item-title" data-list="{{$list}}" @if($editing||old('editor')) data-open @endif>
@if($editing || auth()->user()->can('createProducts',$tenant))
<form method="post" action="{{$base}}/catalog{{$editing?'/'.$editing->id:''}}{{$suffix}}" enctype="multipart/form-data" class="panel stack" id="new">@csrf
@if($editing)@method('PATCH')@endif
<input type="hidden" name="version" value="{{$tenant->catalog_version}}">
<input type="hidden" name="editor" value="1">
<div class="modal-head"><div><h3 id="item-title">{{$editing?'Edit item':'New item'}}</h3><small class="subtle">Catalog version {{$tenant->catalog_version}}</small></div><button type="button" class="icon" data-close aria-label="Close"><i data-lucide="x"></i></button></div>
@if($errors->any())<p class="notice error" role="alert"><i data-lucide="circle-alert"></i>{{$errors->first()}}</p>@endif
@can('manage',$tenant)<div><button type="button" class="link" data-fields><i data-lucide="columns-3"></i>Add or edit custom fields</button></div>@endcan
<div class="editor-grid">
<label>{{$settings['name']}} *<input name="name" required maxlength="150" value="{{old('name',$editing?->name)}}"></label>
@if($settings['manual_code'])<label>{{$settings['sku']}} *<input name="sku" required maxlength="64" value="{{old('sku',$editing?->sku)}}"></label>@endif
@foreach($fields as $f)
@continue($f->id===$stock?->id)
@php
$key=$f->key();
$value=old('fields.'.$key,$f->inventory_role==='minimum'&&$editing?->reorder_milli!==null?\App\Services\Inventory::display($editing->reorder_milli):($editing?->attributes[$key]??null));
$type=match($f->type){'integer','money'=>'number','phone'=>'tel',default=>$f->type};
@endphp
<label @class(['span-2'=>$type==='textarea'])>{{$f->label}} {{$f->required?'*':''}}
@if(in_array($type,['boolean','select']))
<select name="fields[{{$key}}]" @required($f->required)><option value="">Choose…</option>
@foreach($type==='boolean'?['Yes','No']:$f->choices as $choice)<option value="{{$choice}}" @selected($value===$choice)>{{$choice}}</option>@endforeach</select>
@elseif($type==='textarea')
<textarea name="fields[{{$key}}]" @required($f->required) maxlength="3000">{{$value}}</textarea>
@else
<input name="fields[{{$key}}]" type="{{$type}}" @if($type==='number') step="{{match($f->type){'integer'=>'1','money'=>'0.01',default=>'any'} }}" @endif value="{{$value}}" @required($f->required)>
@endif</label>
@endforeach
</div>
<div class="inventory-box">
<h3><i data-lucide="boxes"></i>Inventory</h3><p>Inventory flags low stock at or below {{ $minimum?->label??'the reorder level' }}.</p><p>@if($editing?->stock_milli!==null)Enter the new count to record an adjustment. The sale unit stays fixed. <a class="link" href="{{$base}}/catalog/{{$editing->id}}/stock">View history</a>@else Enter an opening count to track sales. Leave blank for untracked items.@endif</p>
<input type="hidden" name="balance" value="{{old('balance',$editing?->stock_milli)}}">
<div class="editor-grid">
<label>{{$stock?->label??'Stock on hand'}}<input data-count type="number" min="0" max="999999999999.999" step="0.001" name="{{$stock?'fields['.$stock->key().']':'stock'}}" value="{{old($stock?'fields.'.$stock->key():'stock',$editing?->stock_milli!==null?\App\Services\Inventory::display($editing->stock_milli):'')}}" @required($stock?->required)></label>
@if(!$minimum)<label>Reorder level<input type="number" step="0.001" min="0" max="999999999999.999" name="reorder" value="{{old('reorder',$editing?->reorder_milli!==null?\App\Services\Inventory::display($editing->reorder_milli):'')}}" placeholder="Optional"></label>@endif
@if(!$unit)<label>Sale unit<input name="sale_unit" maxlength="100" placeholder="kg, pack, bottle" value="{{old('sale_unit',$editing?->sale_unit)}}" @readonly($editing?->stock_milli!==null)></label>@else<p>Measured in “{{$unit->label}}” above.</p>@endif
</div></div>
@if($settings['photo'])<x-upload name="image" label="Photo"/>@endif
<div class="modal-foot"><button type="button" class="btn ghost" data-close>Cancel</button><button class="btn">Save item</button></div></form>
@endif
</dialog>
@can('manage',$tenant)
<dialog class="modal" id="field-modal" aria-labelledby="fields-title">
<div class="panel stack" id="fields"><div class="modal-head"><div><h3 id="fields-title">Fields &amp; columns</h3><small class="subtle">Changes apply to this business only</small></div><button class="btn soft sm" type="button" data-close>Done</button></div>
<p class="danger" role="alert" id="field-message"></p>
<details><summary><span class="actions" style="gap:8px"><i data-lucide="plus"></i>Add a field</span></summary>@include('field-settings',['field'=>null])</details>
<details><summary><span class="actions" style="gap:8px"><i data-lucide="sliders-horizontal"></i>Catalog layout</span></summary>
<form class="stack mt-4" method="post" action="{{$base}}/settings">@csrf @method('PATCH')
<input type="hidden" name="version" value="{{$tenant->catalog_version}}">
<div class="editor-grid">@foreach(['title'=>'Catalog title','name'=>'Item name label','sku'=>'Item code label'] as $key=>$label)
<label>{{$label}}<input name="{{$key}}" maxlength="60" required value="{{$settings[$key]}}"></label>@endforeach</div>
<label><input name="manual_code" value="1" type="checkbox" @checked($settings['manual_code'])> Enter and display item codes. Otherwise generate automatically.</label>
<label><input name="photo" value="1" type="checkbox" @checked($settings['photo'])> Show photos and allow uploads</label>
<div><button class="btn">Save layout</button></div></form></details>
<p class="hint">Hide a column to keep collecting its values. Archive a field to remove it from both the form and table. Restore it to see saved values again.</p>
<div class="between" id="field-pages" hidden><button type="button" class="btn soft sm">Previous</button><small class="subtle"></small><button type="button" class="btn soft sm">Next</button></div>
@foreach($all as $f)
<div class="field-row" data-field-row>
<div class="between"><div><b>{{$f->label}}</b> @if($f->inventory_role)<span class="tag-soft">Inventory · {{$f->inventory_role}}</span>@endif<p class="hint">{{$f->archived?'Archived':$f->position.' · '.$f::TYPES[$f->type].($f->required?' · required':'')}}</p></div>
<form class="actions" action="{{$base}}/fields/{{$f->id}}" method="post">@csrf @method('PATCH')
<input type="hidden" name="version" value="{{$tenant->catalog_version}}">
@if(!$f->archived)<button class="link" name="action" value="toggle">{{$f->visible?'Hide column':'Show column'}}</button>@endif
<button class="btn soft sm" name="action" value="{{$f->archived?'restore':'archive'}}"><i data-lucide="{{$f->archived?'undo-2':'archive'}}"></i>{{$f->archived?'Restore':'Archive'}}</button></form></div>
@if(!$f->archived)<details><summary>Edit field</summary>@include('field-settings',['field'=>$f])</details>@endif
</div>
@endforeach
</div></dialog>
@endcan
@can('deleteProducts',$tenant)
<dialog class="modal compact" id="delete-modal" aria-labelledby="delete-title"><form class="panel stack" method="post">@csrf @method('DELETE')
<h3 id="delete-title">Delete <span></span>?</h3><p>This removes the item from your catalog. Existing invoices and stock history are kept. The code stays reserved.</p>
<div class="form-actions"><button class="btn ghost" type="button" data-close>Cancel</button><button class="btn danger-btn">Delete item</button></div></form></dialog>
@endcan
</div></x-layout>
