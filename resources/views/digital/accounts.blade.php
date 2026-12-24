<x-layout :title="$reminders?'Payment reminders':ucfirst($side).' Khata'">
<div class="page dk">
<x-page-head :title="$reminders?'Payment reminders':ucfirst($side).' Khata'" :eyebrow="$tenant->name.' · Digital Khata'" :count="$rows->total()">
@can('open'.ucfirst($side),$tenant)<button class="btn soft" data-dialog="party-{{$side}}">+ New {{$side}}</button>@endcan
<button class="btn" data-dialog="quick-khata">Record transaction</button>
</x-page-head>
@include('digital.nav')
@if($reminders)<p>WhatsApp reminders open a draft. An initiation is logged, without assuming delivery. Vendor reminders are internal.</p>@endif
@if($source)<div class="notice warn">Reconcile {{$side==='customer'?$source->number.' · '.$source->customer.' · '.$tenant->currency.' '.\App\Services\Ledger::amount($source->balance_minor):$source->number().' · '.$source->supplier}}. Select the correct account, then confirm the outstanding amount. <a href="{{$base}}/accounts/{{$side}}">Cancel</a></div>@endif
<section class="panel sheet">
<form class="dk-filters" method="get">
@if($source)<input type="hidden" name="{{$side==='customer'?'invoice':'delivery'}}" value="{{$source->id}}">@endif
<label>Find account<input name="q" type="search" value="{{request('q')}}" placeholder="Name, company or phone" data-debounce></label>
@if($reminders)<label>Accounts<select name="side">@foreach($sides as $s)<option @selected($side===$s) value="{{$s}}">{{ucfirst($s)}}</option>@endforeach</select></label>@endif
@foreach(['status'=>[''=>'Any balance','open'=>'Outstanding','overdue'=>'Overdue','settled'=>'Settled','advance'=>'Advance','limit'=>'Over limit'],'active'=>[''=>'Any status','1'=>'Active','0'=>'Inactive'],'due'=>[''=>'All dates']+\App\Services\LedgerReports::DUE,'sort'=>['name'=>'Name','balance'=>'Highest balance','last'=>'Latest transaction','due'=>'Next due']] as $field=>$options)
<label>{{ucfirst($field)}}<select name="{{$field}}">@foreach($options as $key=>$label)<option value="{{$key}}" @selected((string)request($field)===(string)$key)>{{$label}}</option>@endforeach</select></label>
@endforeach
<label>Last entry from<input name="from" type="date" value="{{request('from')}}"></label><label>Through<input name="to" type="date" value="{{request('to')}}"></label>
<button class="btn soft">Apply</button><a class="link" href="{{url()->current()}}">Clear</a></form>
<div class="scroll"><table class="dk-table"><thead><tr><th>Account</th><th>Bakaya</th><th>Next due</th><th>Opening</th><th>{{$side==='customer'?'Sales':'Purchases'}}</th><th>Payments</th><th>Adjustments</th><th>Last credit</th><th>Last payment</th><th>Last entry</th><th>Actions</th></tr></thead>
<tbody>@forelse($rows as $a)
<tr><td data-label="Account"><a class="link" href="{{$base}}/account/{{$a->id}}">{{$a->name}}</a><p>{{$a->phone}} · {{$a->active?'Active':'Inactive'}}</p></td>
<td data-label="Balance"><b>{{$tenant->currency}} {{\App\Services\Ledger::amount($a->balance)}}</b>
<p>{{$a->balance<0?'Advance':($a->balance===0?'Settled':($side==='customer'?'Lena hai':'Dena hai'))}}</p>@if($a->limit_minor!==null && $a->balance>$a->limit_minor)<span class="dk-late">Over limit</span>@endif</td>
<td data-label="Next due">{{$a->next_due??'—'}}@if($a->overdue)<p class="dk-late">Overdue {{\App\Services\Ledger::amount($a->overdue)}}</p>@endif</td>
@foreach(['Opening'=>$a->opening,'Credit'=>$a->credits,'Payments'=>-$a->payments,'Adjustments'=>$a->adjustments] as $label=>$value)<td data-label="{{$label}}">{{\App\Services\Ledger::amount($value??0)}}</td>@endforeach
@foreach(['Last credit'=>$a->last_credit,'Last payment'=>$a->last_payment,'Last entry'=>$a->last_on] as $label=>$value)<td data-label="{{$label}}">{{$value??'—'}}</td>@endforeach
<td data-label="Actions"><div class="stack-tight">
@if($a->active)<button type="button" class="link" data-dialog="quick-khata" data-party-id="{{$a->id}}" data-name="{{$a->name}}" data-limit="{{$a->limit_minor}}" data-balance="{{$a->balance}}">{{$source?'Link balance':'Add entry'}}</button>@endif
@include('digital.remind',['person'=>$a])
@if($a->reminded)<small>Initiated {{\Carbon\Carbon::parse($a->reminded)->timezone($tenant->timezone)->format('d M Y')}}</small>@endif
</div></td></tr>
@empty<tr><td colspan="11">No matching accounts. Open a khata or change your filters.</td></tr>@endforelse</tbody></table></div>
<div class="sheet-foot">{{$rows->links()}}</div></section>
@include('digital.quick')
@can('open'.ucfirst($side),$tenant)@include('digital.party')@endcan
</div></x-layout>
