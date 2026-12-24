@props(['value','tone'=>null])
@php
$key=Str::lower((string)$value);
$tone=$tone??match(true){
 Str::contains($key,['active','approved','paid','enabled','received']) => 'success',
 Str::contains($key,['pending','partial','awaiting','credit','low','trial']) => 'warning',
 Str::contains($key,['rejected','suspended','expired','overdue','disabled','sold out','hidden']) => 'danger',
 Str::contains($key,['sample','draft','unclassified']) => 'info',
 default => 'brand'};
@endphp
<span {{$attributes->merge(['class'=>'pill'])}} data-tone="{{$tone}}">{{$value}}</span>
