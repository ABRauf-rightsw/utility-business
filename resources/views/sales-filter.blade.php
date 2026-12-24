<form class="filters" action="{{$target}}" method="get" role="search">
<span class="input-icon" style="flex:1 1 220px"><i data-lucide="search"></i><input type="search" name="q" aria-label="Search" placeholder="{{$placeholder}}" value="{{request('q')}}" maxlength="150"></span>
<select name="period" aria-label="Sales period">@foreach(['today'=>'Today','week'=>'This week','month'=>'This month','all'=>'All dates'] as $key=>$title)<option value="{{$key}}" @selected(request('period',$default)===$key)>{{$title}}</option>@endforeach</select>
<button class="btn soft">Apply</button>@if(request()->filled('q')||request()->filled('period'))<a class="btn ghost" href="{{$target}}">Clear</a>@endif</form>
