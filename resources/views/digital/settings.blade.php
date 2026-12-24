<x-layout title="Khata settings"><div class="page dk">
<x-page-head title="Khata settings" :eyebrow="$tenant->name"/>
@include('digital.nav')
@php($preferences=$tenant->ledger_preferences??[])
<form class="panel stack" method="post">@csrf
<h2>Credit and reminders</h2>
<div class="dk-grid">
@foreach(['policy'=>['warn'=>'Warn and allow','block'=>'Block excess credit','override'=>'Require authorized override'],'language'=>['en'=>'English','ur'=>'اردو','roman'=>'Roman Urdu']] as $field=>$values)
<label>{{ucfirst($field)}}<select name="{{$field}}">@foreach($values as $key=>$label)<option value="{{$key}}" @selected(($preferences[$field]??null)===$key)>{{$label}}</option>@endforeach</select></label>@endforeach
<label>Minimum days between reminders<input name="frequency" type="number" min="0" max="90" required value="{{$preferences['frequency']??1}}"></label>
<label>Sender name<input name="sender" placeholder="{{$tenant->name}}" value="{{$preferences['sender']??''}}"></label>
<label>Contact<input name="contact" placeholder="{{$tenant->phone}}" value="{{$preferences['contact']??''}}"></label></div>
<p>Leave messages empty for the language default. Use {name}, {business}, {amount}, {balance}, {due} and {contact}.</p>
@foreach(['reminder'=>'Reminder','confirmation'=>'Payment confirmation'] as $field=>$label)
<label>{{$label}}<textarea name="{{$field}}" rows="4" dir="auto" maxlength="1000">{{$preferences[$field]??''}}</textarea></label>@endforeach
<button class="btn">Save preferences</button></form></div></x-layout>
