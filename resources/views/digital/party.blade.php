@php($p=$party??null)
<dialog class="dk-modal" id="party-{{$side}}" aria-label="{{ucfirst($side)}} account">
<form method="post" action="{{$p?$base.'/account/'.$p->id:$base.'/accounts'}}" class="stack" data-party data-endpoint="{{$base}}/lookup" data-side="{{$side}}">@csrf
<div class="between"><h2>{{$p?'Update':'Open'}} {{$side}} khata</h2><button class="btn soft" type="button" data-close>Close</button></div>
@if(!$p)
<input type="hidden" name="side" value="{{$side}}"><input type="hidden" name="request_key" value="{{Str::uuid()}}">
@can($side==='customer'?'viewInvoices':'receiveStock',$tenant)
<label>Look up an existing {{$side==='customer'?'invoice customer':'delivery supplier'}}<input type="search" data-source autocomplete="off" placeholder="Search by name"></label><div data-matches></div>
@endcan
@endif
<div class="dk-grid">
@foreach(['name'=>'Name','phone'=>'Mobile','whatsapp'=>'WhatsApp number','company'=>'Company','email'=>'Email','address'=>'Address','limit'=>'Credit limit','days'=>'Payment terms in days'] as $field=>$label)
<label>{{$label}}<input name="{{$field}}" type="{{$field==='email'?'email':($field==='days'?'number':'text')}}" value="{{old($field,$field==='limit'?($p?->limit_minor!==null?str_replace(',','',\App\Services\Ledger::amount($p->limit_minor)):''):$p?->$field)}}" @required($field==='name')></label>
@endforeach
@if(!$p)
<label>Paper register balance<select name="direction"><option value="none">No opening balance</option><option value="due">{{$side==='customer'?'Customer owes us':'We owe vendor'}}</option><option value="advance">{{$side==='customer'?'We owe customer':'Vendor owes us'}}</option></select></label>
<label>Opening amount · {{$tenant->currency}}<input name="amount" inputmode="decimal"></label>
<label>Balance date<input type="date" name="posted_on" max="{{$today}}" value="{{$today}}" required></label>
<label>Due date<input type="date" name="due_on"></label>
@can('ledgerArchive',$tenant)<label class="choice"><input type="checkbox" name="inactive" value="1">Start inactive</label>@endcan
@endif
</div><label>Notes<textarea name="notes" maxlength="1500">{{old('notes',$p?->notes)}}</textarea></label>
<button class="btn">Save account</button></form></dialog>
