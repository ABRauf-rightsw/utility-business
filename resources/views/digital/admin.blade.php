<x-layout title="Digital Khata access"><div class="page dk">
<x-page-head title="Digital Khata access" eyebrow="Super admin · Modules" description="The strictest applicable limit wins. Zero means no extra limit. Disabling access preserves the journal."/>
<div class="dk-stats">@foreach(['Businesses using Khata'=>$usage->businesses,'Accounts'=>$usage->accounts,'Ledger transactions'=>$usage->entries] as $label=>$value)<x-stat icon="book-open" :label="$label" :value="$value"/>@endforeach</div>
@foreach(['global'=>[$global],'plan'=>$plans,'business'=>$businesses] as $group=>$targets)
<h2>{{ucfirst($group)}} settings</h2>
@if($group==='business')<form class="actions"><input type="search" name="q" value="{{request('q')}}" placeholder="Find a business"><button class="btn">Search</button></form>@endif
@foreach($targets as $target)
@php($access=($group==='global'?$target->rules:$target->ledger_access)??[])
<details class="panel" @if($group==='global') open @endif><summary>{{$target->name??'Platform defaults'}} · {{($access['enabled']??true)?'Allowed':'Disabled'}}</summary>
<form class="stack" action="/platform/digital-khata/{{$group}}/{{$target->id}}" method="post">@csrf
<div class="dk-grid">@foreach(['customer'=>'Customer accounts','vendor'=>'Vendor accounts','monthly'=>'Entries per month'] as $field=>$label)
<label>{{$label}}<input name="{{$field}}" type="number" min="0" required value="{{$access[$field]??0}}"></label>@endforeach</div>
<div class="actions">@foreach(['enabled'=>'Module access','reports'=>'Advanced reports','exports'=>'Document exports'] as $field=>$label)<label class="choice"><input name="{{$field}}" type="checkbox" value="1" @checked($access[$field]??true)>{{$label}}</label>@endforeach
<button class="btn">Save access</button></div></form></details>@endforeach @endforeach
{{$businesses->links()}}</div></x-layout>
