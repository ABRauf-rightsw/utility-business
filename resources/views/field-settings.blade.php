<form class="stack mt-4" action="{{$base}}/fields{{$field?'/'.$field->id:''}}" method="post">@csrf
@if($field)@method('PATCH')@endif
<input type="hidden" name="version" value="{{$tenant->catalog_version}}">
<div class="editor-grid">
<label>Field label<input name="label" maxlength="60" required value="{{$field?->label}}" placeholder="e.g. Batch number"></label>
@if($field)<input type="hidden" name="type" value="{{$field->type}}">@else
<label>Data type<select name="type">@foreach(\App\Models\ProductField::TYPES as $value=>$label)<option value="{{$value}}">{{$label}}</option>@endforeach</select></label>
@endif
@if(!$field||$field->type==='select')<label class="span-2">Dropdown choices, separated by commas<input name="choices" value="{{implode(', ',$field?->choices??[])}}" placeholder="Small, Medium, Large"></label>@endif
<label>Order · lowest first<input type="number" name="position" min="0" max="65535" required value="{{$field?->position??min(65535,($fields->max('position')??0)+10)}}"></label>
</div>
<label><input type="checkbox" value="1" name="required" @checked($field?->required)> Required when saving</label>
<div><button class="btn soft" name="action" value="save">{{$field?'Save field':'Add field'}}</button></div></form>
