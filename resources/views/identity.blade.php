<x-layout :title="Str::headline($mode)">
@php
$heading=['register'=>'Register a business','login'=>'Welcome back','forgot-password'=>'Recover access','reset-password'=>'Set a new password'][$mode];
$intro=['register'=>'Request a free 14-day workspace preview. Your trial begins after approval.','login'=>'Sign in to your business workspace or platform console.','forgot-password'=>'Enter your email and we will send a password reset link.','reset-password'=>'Choose a new password with at least 12 characters.'][$mode];
@endphp
<form @class(['form','wide'=>$mode==='register']) method="post" action="/{{$mode}}">
@csrf
<div class="form-head"><span class="eyebrow">Utility Businesses</span><h1>{{$heading}}</h1><p>{{$intro}}</p></div>
@if($mode==='reset-password')<input type="hidden" name="token" value="{{request()->route('token')}}">@endif
@if($mode==='register')
<div class="divider">Owner</div>
<div class="editor-grid">
<label>Owner name<input name="name" required autocomplete="name" value="{{old('name')}}"></label>
<label>Mobile number<input type="tel" name="phone" required autocomplete="tel" value="{{old('phone')}}" placeholder="03XX XXXXXXX"></label>
</div>
@endif
<label>Email address<input name="email" type="email" required autocomplete="email" value="{{old('email',request('email'))}}" placeholder="you@business.pk"></label>
@if($mode!=='forgot-password')
<div @class(['editor-grid'=>$mode!=='login'])>
<label>Password<span class="password-field"><input type="password" name="password" autocomplete="{{$mode==='login'?'current':'new'}}-password" required @if($mode!=='login') minlength="12" placeholder="At least 12 characters" @endif><button type="button" data-password-toggle aria-label="Show password" aria-pressed="false"><i data-lucide="eye" class="when-hidden"></i><i data-lucide="eye-off" class="when-shown" hidden></i></button></span></label>
@if($mode!=='login')<label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>@endif
</div>
@endif
@if($mode==='register')
<div class="divider">Business</div>
<label>Business name<input name="business" required value="{{old('business')}}" autocomplete="organization"></label>
<div class="editor-grid">
<label>City<input name="city" required value="{{old('city')}}" autocomplete="address-level2"></label>
<label>Industry<select name="industry" required><option value="">Choose an industry</option>@foreach(config('business.industries') as $item)<option @selected(old('industry',request('industry'))===$item)>{{$item}}</option>@endforeach</select></label>
</div>
@endif
<button class="btn large full">{{['register'=>'Request access','login'=>'Sign in','forgot-password'=>'Send reset link','reset-password'=>'Reset password'][$mode]}} <i data-lucide="arrow-right" class="arrow"></i></button>
@if($mode==='login')<div class="form-alt"><a href="/forgot-password">Forgot password?</a><span>New here? <a class="link" href="/register">Register</a></span></div>@else<div class="form-alt"><a class="link" href="/login"><i data-lucide="arrow-left"></i>Back to sign in</a>@if($mode==='register')<span class="hint">No card required</span>@endif</div>@endif
</form></x-layout>
