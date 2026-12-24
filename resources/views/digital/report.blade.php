<x-layout :title="$report['title']">
@php
$money=fn($v)=>$tenant->currency.' '.\App\Services\Ledger::amount($v);
$view=$report['view'];
$asOf=in_array($view,['aging','due','open','advance','settled']);
@endphp
<div class="page dk">
<x-page-head :title="$account&&!$receipt?$account->name:$report['title']" :eyebrow="$tenant->name.' · '.$report['period']">
@if($account && $account->active && !$receipt)<button class="btn" data-dialog="quick-khata">+ Record transaction</button>@endif
@if($rules['exports'])@can('ledgerExport',$tenant)
@foreach(['pdf'=>'PDF','xlsx'=>'XLSX','print'=>'Print'] as $format=>$label)<a class="btn soft" href="{{request()->fullUrlWithQuery(['export'=>$format,'page'=>null])}}">{{$label}}</a>@endforeach
<button class="btn soft" hidden data-share>Share PDF</button>@endcan @endif
</x-page-head>
@include('digital.nav')
@if($account)
@php($side=$account->side)
<section class="panel stack">
<div class="between"><div><small>{{strtoupper($side)}} · #{{$account->id}} · {{$account->active?'Active':'Inactive'}}</small>
<h2>{{$account->name}}</h2><p>{{implode(' · ',array_filter([$account->company,$account->phone,$account->whatsapp,$account->email,$account->address]))}}</p></div>
<div class="actions">
@if($receipt)<a class="link" href="{{$base}}/account/{{$account->id}}">Statement</a>
@if($receipt->reversal()->exists())<b class="dk-late">Reversed</b>@else @include('digital.remind',['person'=>$account,'confirmation'=>$receipt->id]) @endif
@else
@include('digital.remind',['person'=>$account])
@include('digital.remind',['person'=>$account,'statement'=>true])
@can('ledgerSettings',$tenant)<button class="btn soft" data-dialog="party-{{$side}}">Edit details</button>@endcan
@can('ledgerArchive',$tenant)<form method="post" action="{{$base}}/account/{{$account->id}}/archive">@csrf<input type="hidden" name="active" value="{{(int)!$account->active}}"><button class="btn soft">{{$account->active?'Archive':'Restore'}}</button></form>@endcan
@endif</div></div>
@if($receipt)<b>{{$tenant->name}} · {{$tenant->phone}} · {{$money(-$receipt->delta)}} via {{\App\Models\InvoicePayment::METHODS[$receipt->method]}}</b>
@else
<div class="dk-grid">@foreach(['Current balance'=>$money($account->balance),'Credits'=>$money($account->credits??0),'Payments'=>$money(-$account->payments),'Overdue'=>$money($account->overdue??0),'Available credit'=>$account->limit_minor===null?'No limit':$money(max(0,$account->limit_minor-$account->balance)),'Last payment'=>$account->last_payment,'Next due'=>$account->next_due,'Default terms'=>$account->days===null?'—':$account->days.' days'] as $label=>$value)<p>{{$label}} · <b>{{$value??'—'}}</b></p>@endforeach</div>
@if($account->balance<0)<b>Advance balance</b>@endif<p>{{$account->notes}}</p>
@endif</section>
@if(!$receipt && $open->count())
<details class="panel"><summary>Open items · {{$open->total()}}</summary>
@foreach($open as $entry)<div class="between"><span>#{{$entry->id}} · {{$entry->description}}</span><b>{{$entry->due_on??'No due date'}} · {{$money($entry->residual)}}</b></div>@endforeach
{{$open->links()}}</details>@endif
@endif
@if(!$receipt)
<form method="get" class="panel dk-filters">
@if($advanced)
<label>Report<select name="view" data-report>@foreach(\App\Services\LedgerReports::VIEWS as $key=>$title)<option value="{{$key}}" @selected($key===$view)>{{$title}}</option>@endforeach</select></label>
@endif
@if(!$account)
<label>Side<select name="side"><option value="">All accounts</option>@foreach($sides as $s)<option value="{{$s}}" @selected(request('side')===$s)>{{ucfirst($s)}}</option>@endforeach</select></label>
<label>Search<input name="q" value="{{request('q')}}" placeholder="Name, mobile, ID or reference"></label>
<label>Account ID<input name="account" type="number" min="1" value="{{request('account')}}"></label>
<label>Account status<select name="active"><option value="">Any</option><option value="1" @selected(request('active')==='1')>Active</option><option value="0" @selected(request('active')==='0')>Archived</option></select></label>
@if(in_array($view,['entries','payment','credit','adjustment','methods','due']))
@foreach(['kind'=>\App\Services\Ledger::TYPES+['opening'=>'Opening','reversal'=>'Reversal'],'method'=>\App\Models\InvoicePayment::METHODS,'status'=>['pending'=>'Unpaid','partial'=>'Partially paid','settled'=>'Settled','reversed'=>'Reversed','advance'=>'Advance','overdue'=>'Overdue']] as $field=>$options)
<label>{{ucfirst($field)}}<select name="{{$field}}"><option value="">All</option>@foreach($options as $key=>$label)<option value="{{$key}}" @selected(request($field)===$key)>{{$label}}</option>@endforeach</select></label>@endforeach
@endif @endif
@if($view==='day')<label>Roznamcha date<input type="date" name="day" value="{{request('day',$today)}}"></label>
@elseif($view==='due')<label>Due<select name="due">@foreach(\App\Services\LedgerReports::DUE as $key=>$label)<option value="{{$key}}" @selected(request('due')===$key)>{{$label}}</option>@endforeach</select></label>
@elseif(!$asOf)
<label>Period<select name="period">@foreach(\App\Services\LedgerReports::PERIODS as $key=>$title)<option value="{{$key}}" @selected(request('period')===$key)>{{$title}}</option>@endforeach</select></label>
@foreach(['from','to'] as $field)<label>{{ucfirst($field)}}<input name="{{$field}}" type="date" value="{{request($field)}}"></label>@endforeach
@endif
<button class="btn">Apply</button><a class="link" href="{{url()->current()}}">Clear</a></form>@endif
<section class="panel sheet">
<div class="dk-summary">@foreach($report['meta']+$report['totals'] as $key=>$n)<span>{{$report['cols'][$key]??$key}} <b>{{$money($n)}}</b></span>@endforeach</div>
<div class="scroll"><table class="dk-table"><thead><tr>@foreach($report['cols'] as $label)<th>{{$label}}</th>@endforeach<th>Actions</th></tr></thead>
<tbody>@forelse($rows as $row)
<tr>@foreach($book->cells($row,$report) as $cell)<td data-label="{{array_values($report['cols'])[$loop->index]}}">{{$cell}}</td>@endforeach
<td data-label="Actions"><div class="stack-tight">
@if($row instanceof \App\Models\LedgerEntry && $view!=='methods')
@if(!$account)<a class="link" href="{{$base}}/account/{{$row->account_id}}">Statement</a>@endif
@if($row->kind==='payment' && !$receipt)<a class="link" href="{{$base}}/entries/{{$row->id}}/receipt">Receipt</a>@endif
@if($row->evidence_exists)<a class="link" target="_blank" rel="noopener" href="{{$base}}/entries/{{$row->id}}/evidence">Image</a>@endif
@if($view==='due'&&!$account)@include('digital.remind',['person'=>$row->account])@endif
@if(!$row->reversal_exists && !$row->reversal_of && !$row->invoice_id && !$row->receipt_id && !$receipt)
@can('ledgerReverse',$tenant)<details><summary>Correct / reverse</summary><form class="stack" method="post" action="{{$base}}/entries/{{$row->id}}/reverse">@csrf<input type="hidden" name="request_key" value="{{Str::uuid()}}"><label>Reason<input name="reason" required maxlength="500"></label>@if($row->kind!=='opening')<label>Replacement amount (optional)<input name="corrected" inputmode="decimal"></label><label>New description<input name="corrected_description" maxlength="500"></label><small>Leave amount blank to reverse only. Replacements use the original date.</small>@endif<button class="btn soft">Confirm reversal</button></form></details>@endcan
@endif
@elseif($row instanceof \App\Models\LedgerAccount)
<a class="link" href="{{$base}}/account/{{$row->id}}">Statement</a>
@if(in_array($view,['open','aging']))@include('digital.remind',['person'=>$row])@endif
@endif
</div></td></tr>
@empty<tr><td colspan="{{count($report['cols'])+1}}">No entries match this selection.</td></tr>@endforelse</tbody></table></div>
<div class="sheet-foot">{{$rows->links()}}</div></section>
@if($account&&!$receipt)
@include('digital.quick')
@can('ledgerSettings',$tenant)@include('digital.party',['party'=>$account])@endcan
@endif
</div></x-layout>
