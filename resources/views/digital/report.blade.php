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
@php
$side=$account->side;
@endphp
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
@php
$columns=$account ? array_diff_key($report['cols'],array_flip(['id','reference','kind','method'])) : $report['cols'];
$showActions=$view!=='methods';
$summary=$report['meta']+$report['totals'];
if($account) $summary=['Opening'=>$summary['Opening']]+$report['totals']+['Closing'=>$summary['Closing']];
@endphp
<section class="panel sheet dk-report">
@if($summary)
<div class="dk-totals">
@foreach($summary as $key=>$n)
<div class="dk-total" data-metric="{{$key}}">
<span>{{$report['cols'][$key]??$key}}</span>
<strong><small>{{$tenant->currency}}</small> {{\App\Services\Ledger::amount($n)}}</strong>
</div>
@endforeach
</div>
@endif
<div class="scroll"><table class="dk-table dk-journal {{$account?'dk-statement':''}}" aria-label="{{$report['title']}}">
<thead><tr>
@foreach($columns as $key=>$label)
<th scope="col" @class(['dk-amount'=>in_array($key,$report['money'])])>{{$label}}</th>
@endforeach
@if($showActions)<th class="dk-controls" scope="col">Actions</th>@endif
</tr></thead>
<tbody>@forelse($rows as $row)
@php($cells=array_combine(array_keys($report['cols']),$book->cells($row,$report)))
<tr>
@foreach($columns as $key=>$label)
@php($number=in_array($key,$report['money']))
<td data-label="{{$label}}" data-field="{{$key}}" @class(['dk-amount'=>$number])>
@if($account && $key==='posted_on')
<time datetime="{{$cells[$key]}}">{{\Illuminate\Support\Carbon::parse($cells[$key])->format('d M Y')}}</time>
<small class="dk-subline">#{{$cells['id']}}</small>
@elseif($account && $key==='description')
<b>{{$cells[$key]}}</b>
<div class="dk-subline"><span class="dk-kind" data-kind="{{$row->bucket}}">{{$cells['kind']}}</span>
@if($row->method){{$cells['method']}}@endif
@if($row->reference && !str_contains($cells[$key],$row->reference))<span>{{$row->reference}}</span>@endif</div>
@elseif($account && in_array($key,['credit','paid','adjustments']) && $cells[$key]==='0.00')
<span class="dk-zero" aria-label="0.00">—</span>
@else
{{$cells[$key]}}
@endif
</td>
@endforeach
@if($showActions)
<td class="dk-controls" data-label="Actions"><div class="dk-row-tools">
@if($row instanceof \App\Models\LedgerEntry)
@if(!$account)<a class="link" href="{{$base}}/account/{{$row->account_id}}">Statement</a>@endif
@if($row->kind==='payment' && !$receipt)<a class="link" href="{{$base}}/entries/{{$row->id}}/receipt"><i data-lucide="receipt"></i>Receipt</a>@endif
@if($row->evidence_exists)<a class="link" target="_blank" rel="noopener" href="{{$base}}/entries/{{$row->id}}/evidence"><i data-lucide="image"></i>Image</a>@endif
@if($view==='due'&&!$account)@include('digital.remind',['person'=>$row->account])@endif
@if(!$row->reversal_exists && !$row->reversal_of && !$row->invoice_id && !$row->receipt_id && !$receipt)
@can('ledgerReverse',$tenant)
<button class="dk-correct" type="button" data-dialog="reverse-{{$row->id}}" aria-haspopup="dialog" aria-label="Correct or reverse entry #{{$row->id}}">
<i data-lucide="undo-2"></i>{{$row->kind==='opening'?'Reverse':'Correct / reverse'}}
</button>
@push('dk-reversals')
@include('digital.reversal',['entry'=>$row])
@endpush
@endcan
@endif
@elseif($row instanceof \App\Models\LedgerAccount)
<a class="link" href="{{$base}}/account/{{$row->id}}">Statement</a>
@if(in_array($view,['open','aging']))@include('digital.remind',['person'=>$row])@endif
@endif
</div></td>
@endif
</tr>
@empty<tr><td colspan="{{count($columns)+(int)$showActions}}">No entries match this selection.</td></tr>@endforelse</tbody></table></div>
<div class="sheet-foot">{{$rows->links()}}</div></section>
@stack('dk-reversals')
@if($account&&!$receipt)
@include('digital.quick')
@can('ledgerSettings',$tenant)@include('digital.party',['party'=>$account])@endcan
@endif
</div></x-layout>
