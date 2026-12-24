<x-layout :title="$employee?'Edit access':'Add employee'">
@php($base='/workspace/'.$tenant->id.'/employees')
<div class="page">
<x-page-head :title="$employee?'Edit access':'Add employee'" :eyebrow="$tenant->name" :back="$base" backLabel="Employees"/>
<form class="team-form" method="post" action="{{$base}}{{$employee?'/'.$employee->id:''}}">@csrf
<section class="panel stack">
<h2 style="font-size:var(--text-md)">Employee account</h2>
@if($employee)
@method('PATCH')
<div class="person"><span class="avatar">{{mb_substr($employee->user->name,0,1)}}</span><div><b>{{$employee->user->name}}</b><p class="hint">{{$employee->user->email}}</p></div></div>
@else
<label>Full name<input name="name" value="{{old('name')}}" required maxlength="120" autocomplete="off"></label>
<label>Sign-in email<input type="email" name="email" value="{{old('email')}}" required maxlength="200" autocomplete="off"></label>
<div class="editor-grid">
<label>Assign password<span class="password-field"><input type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password"><button type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><i data-lucide="eye" class="when-hidden"></i><i data-lucide="eye-off" class="when-shown" hidden></i></button></span></label>
<label>Confirm password<input type="password" name="password_confirmation" required minlength="12" maxlength="72" autocomplete="new-password"></label>
</div>
<p class="notice"><i data-lucide="info"></i>Use 12–72 ASCII characters. Share the credentials privately. This account can sign in immediately when active.</p>
@endif
<label>Workspace access<select name="enabled"><option value="1" @selected(old('enabled',$employee?->enabled??true))>Active</option><option value="0" @selected(!old('enabled',$employee?->enabled??true))>Disabled</option></select></label>
</section>
<section class="panel stack"><div><h2 style="font-size:var(--text-md)">Permissions</h2><p class="hint" style="margin-top:4px">Issuing includes viewing invoices. Receiving stock or adding, editing or deleting products includes viewing products. Leave all unchecked for no business tools.</p></div>
<div class="grants">
@foreach(\App\Models\Membership::ABILITIES as $key=>$label)
<label class="choice grant"><input type="checkbox" name="permissions[]" value="{{$key}}" @checked(in_array($key,(array)old('permissions',old('enabled')!==null?[]:($employee?->permissions??[])),true))>{{$label}}</label>
@endforeach
</div>
<div class="form-actions"><a class="btn ghost" href="{{$base}}">Cancel</a><button class="btn">{{$employee?'Save access':'Create employee'}}</button></div>
</section></form></div></x-layout>
