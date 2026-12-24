@props(['icon'=>'inbox','title'])
<div class="empty"><span class="chip-icon" data-tone="neutral"><i data-lucide="{{$icon}}"></i></span><b>{{$title}}</b>@if(trim($slot)!=='')<p>{{$slot}}</p>@endif</div>
