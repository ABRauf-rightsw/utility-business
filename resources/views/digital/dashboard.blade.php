<x-layout title="Digital Khata">
@php
$money=fn($x)=>$tenant->currency.' '.\App\Services\Ledger::amount($x);
@endphp
<div class="page dk"><x-page-head title="Digital Khata" :eyebrow="$tenant->name.' · '.$today">
@foreach($sides as $s)@can('open'.ucfirst($s),$tenant)<button class="btn soft" data-dialog="party-{{$s}}">+ {{ucfirst($s)}}</button>@endcan @endforeach
<button class="btn" data-dialog="quick-khata">New transaction</button>
</x-page-head>
@include('digital.nav')
<div class="dk-hero">
<div><small>NET OUTSTANDING · {{$tenant->currency}}</small><h2>{{count($sides)===2?$money($stats['customer']->outstanding-$stats['vendor']->outstanding):'Limited view'}}</h2><p>Receivables less payables. Advances shown separately.</p></div>
<div class="actions">@foreach($sides as $s)
@can('credit'.ucfirst($s),$tenant)<button class="btn soft" data-dialog="quick-khata" data-mode="credit" data-side="{{$s}}">{{$s==='customer'?'Credit sale':'Credit purchase'}}</button>@endcan
@can('pay'.ucfirst($s),$tenant)<button class="btn soft" data-dialog="quick-khata" data-mode="payment" data-side="{{$s}}">{{$s==='customer'?'Receive payment':'Pay vendor'}}</button>@endcan
@endforeach</div></div>
@foreach($stats as $s=>$v)
<div class="dk-stats">
<x-stat icon="wallet" :href="$base.'/accounts/'.$s.'?status=open'" :label="$s==='customer'?'Lena hai · Receivable':'Dena hai · Payable'" :value="$money($v->outstanding)" :foot="'Advances '.$money($v->advances)"/>
<x-stat icon="banknote" :label="$s==='customer'?'Received today':'Paid today'" :value="$money($v->paid)" tone="accent"/>
<x-stat icon="book-open" :label="'Active '.$s.' accounts'" :value="$v->active_count" :href="$base.'/accounts/'.$s.'?active=1'"/>
<x-stat icon="clock" :label="'Overdue · '.$s" :value="$money($v->overdue)" tone="danger" :href="$base.'/reminders?side='.$s.'&due=late'"/>
</div>
@endforeach
<div class="between"><div class="actions"><a class="link" href="{{$base}}/reminders">Payment reminders →</a>@foreach($sides as $s)<a class="link" href="{{$base}}/accounts/{{$s}}">Find {{$s}} statement →</a>@endforeach</div></div>
<div class="dk-grid">
@foreach($series as $period=>$lines)
<section class="panel stack"><h2>{{$period==='daily'?'Seven days':'Six months'}}</h2>
@foreach($lines as $s=>$points)
<div class="between"><b>{{ucfirst($s)}} activity</b><small>Net ledger balance includes advances</small></div>
@php($peak=max(1,...array_map(fn($r)=>max(array_map('abs',array_slice($r,1))),$points)))
<div class="dk-chart">@foreach($points as $point)
<div tabindex="0"><div class="dk-bars">@foreach(['credit','paid','balance'] as $key)<i style="height:{{intdiv(abs($point[$key]),max(1,(int)ceil($peak/100)))}}%"></i>@endforeach</div><small>{{$point['label']}}</small>
<span>@foreach(['credit','paid','balance'] as $key){{ucfirst($key)}} {{$money($point[$key])}}<br>@endforeach</span></div>
@endforeach</div>
@endforeach
<p class="dk-key"><b>● Credit</b> <b>● Payment</b> <b>● Balance magnitude</b></p></section>
@endforeach
@foreach($ranks as $s=>$accounts)
<section class="panel stack"><h2>Highest {{$s}} balances</h2>
@forelse($accounts as $a)<a class="between" href="{{$base}}/account/{{$a->id}}"><b>{{$a->name}}</b><span>{{$money($a->balance)}}</span></a>
@empty<p>No outstanding balances.</p>@endforelse</section>@endforeach
@foreach(['Overdue items'=>$late,'Upcoming dates'=>$upcoming,'Recently recorded'=>$recent] as $title=>$entries)
<section class="panel stack"><h2>{{$title}}</h2>
@forelse($entries as $e)<div class="between"><a class="link" href="{{$base}}/account/{{$e->account_id}}">{{$e->account->name}}</a><span>{{$title==='Recently recorded'?$e->posted_on:$e->due_on}} · {{$money($title==='Recently recorded'?$e->delta:$e->residual)}}</span></div>
@empty<p>No entries yet.</p>@endforelse</section>
@endforeach</div>
@include('digital.quick')
@foreach($sides as $s)@can('open'.ucfirst($s),$tenant)@include('digital.party',['side'=>$s])@endcan @endforeach
</div></x-layout>
