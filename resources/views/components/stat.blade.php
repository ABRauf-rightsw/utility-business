@props(['icon','label','value','href'=>null,'tone'=>null,'foot'=>null,'lead'=>false])
<div @class(['panel','stat','lead'=>$lead])>
<div class="stat-top"><span class="stat-label">{{$label}}</span><span class="chip-icon" @if($tone) data-tone="{{$tone}}" @endif><i data-lucide="{{$icon}}"></i></span></div>
@if($href)<a class="stat-value" href="{{$href}}">{{$value}}</a>@else<span class="stat-value">{{$value}}</span>@endif
@if($foot)<span class="stat-foot">{{$foot}}</span>@endif
</div>
