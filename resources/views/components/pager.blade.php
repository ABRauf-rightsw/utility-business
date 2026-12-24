@if($paginator->hasPages())
<nav class="ledger-pager" aria-label="Pagination">
<span>Showing {{$paginator->firstItem()??0}}–{{$paginator->lastItem()??0}} of {{number_format($paginator->total())}}</span>
<div>
@if($paginator->previousPageUrl())<a rel="prev" href="{{$paginator->previousPageUrl()}}" aria-label="Previous page">‹</a>@endif
@foreach($elements as $element)
@if(is_string($element))<span class="page-extra" aria-hidden="true">…</span>
@else
@foreach($element as $number=>$url)
@if($number===$paginator->currentPage())<b aria-current="page">{{$number}}</b>
@else<a href="{{$url}}" class="{{abs($number-$paginator->currentPage())>1?'page-extra':''}}" aria-label="Page {{$number}}">{{$number}}</a>@endif
@endforeach
@endif
@endforeach
@if($paginator->nextPageUrl())<a rel="next" href="{{$paginator->nextPageUrl()}}" aria-label="Next page">›</a>@endif
</div></nav>
@endif
