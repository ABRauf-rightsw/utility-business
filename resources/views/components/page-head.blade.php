@props(['title','eyebrow'=>null,'description'=>null,'count'=>null,'back'=>null,'backLabel'=>null])
<header {{$attributes->merge(['class'=>'page-head'])}}>
<div>
@if($back)<a class="back" href="{{$back}}"><i data-lucide="arrow-left"></i>{{$backLabel}}</a>@endif
@if($eyebrow)<span class="eyebrow">{{$eyebrow}}</span>@endif
<h1>{{$title}}@if($count!==null)<span class="pill count">{{$count}}</span>@endif</h1>
@if($description)<p>{{$description}}</p>@endif
</div>
@if(trim($slot)!=='')<div class="actions">{{$slot}}</div>@endif
</header>
