<x-layout title="Verify email"><form method="post" class="form">@csrf
<div class="form-head"><span class="chip-icon" data-tone="accent" style="width:52px;height:52px;border-radius:14px"><i data-lucide="mail"></i></span><span class="eyebrow">One more step</span><h1>Check your inbox</h1>
<p>Open the verification link sent to <b>{{auth()->user()->email}}</b> in this browser to continue.</p></div>
<button class="btn large full">Send another link</button>
<p class="hint">Check your spam folder if the email has not arrived within a few minutes.</p></form></x-layout>
