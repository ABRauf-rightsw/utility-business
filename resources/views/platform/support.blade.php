<x-layout title="Support assistant"><div class="page">
<section class="page-hero"><div><span class="eyebrow">Super Admin · Support</span><h1>Support assistant</h1><p>{{ $counts['bot'] }} published answers available to the assistant · {{ $counts['published'] }} of {{ $counts['articles'] }} Help Center articles published</p></div>
<div class="actions"><a class="btn soft" href="/help" target="_blank" rel="noopener"><i data-lucide="globe"></i>View Help Center</a><a class="btn" href="/platform/support/articles/new"><i data-lucide="plus"></i>New answer</a></div></section>

@php($rate=$total?round($answered/$total*100):0)
<div class="metrics">
<x-stat icon="messages-square" label="Questions · 30 days" :value="number_format($total)" lead :foot="$settings['bot_enabled']==='1'?'Assistant is on':'Assistant is off'"/>
<x-stat icon="circle-check" label="Answered" :value="$rate.'%'" :foot="number_format($answered).' matched an answer'"/>
<x-stat icon="circle-help" label="Unanswered" :value="number_format($total-$answered)" tone="accent" :foot="$unanswered->count().' open '.Str::plural('question',$unanswered->count()).' to review'"/>
<x-stat icon="message-circle" label="WhatsApp clicks · 30 days" :value="number_format($clicks->sum())" tone="neutral" :foot="$clicks->isEmpty()?'No clicks yet':'Top source: '.$clicks->keys()->first()"/>
</div>

<div class="admin-grid">
<form class="panel stack" method="post" action="/platform/support/settings" id="settings">@csrf
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Configuration</span><h2>Assistant and WhatsApp</h2></div></div>
<label class="switch-row"><input type="checkbox" name="bot_enabled" value="1" @checked(old('bot_enabled',$settings['bot_enabled'])==='1')><span>Show the support assistant<small>When off, the launcher is hidden and the assistant endpoints return 404.</small></span></label>
<label>Assistant name<input name="bot_name" required maxlength="40" value="{{ old('bot_name',$settings['bot_name']) }}"></label>
<label>Where it appears<select name="bot_visibility">@foreach($visibility as $key=>$label)<option value="{{ $key }}" @selected(old('bot_visibility',$settings['bot_visibility'])===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Welcome message<textarea name="bot_welcome" rows="3" required maxlength="500">{{ old('bot_welcome',$settings['bot_welcome']) }}</textarea></label>
<label>Fallback message<textarea name="bot_fallback" rows="3" required maxlength="500">{{ old('bot_fallback',$settings['bot_fallback']) }}</textarea><small class="hint">Shown with a WhatsApp button when no answer matches.</small></label>
<label>WhatsApp number<input name="whatsapp_number" required inputmode="tel" maxlength="22" value="{{ old('whatsapp_number','+'.$settings['whatsapp_number']) }}" placeholder="+92 308 8591793"></label>
<label>Predefined WhatsApp message<textarea name="whatsapp_message" rows="2" required maxlength="300">{{ old('whatsapp_message',$settings['whatsapp_message']) }}</textarea></label>
<label>Support hours <small class="hint">optional, shown in the Help Center</small><input name="support_hours" maxlength="120" value="{{ old('support_hours',$settings['support_hours']) }}" placeholder="Monday to Saturday, 10 am to 6 pm"></label>
<p class="hint" style="overflow-wrap:anywhere">Current link: {{ \App\Services\SupportSettings::whatsappUrl() }}</p>
<div class="form-actions"><button class="btn"><i data-lucide="check"></i>Save settings</button></div>
</form>

<div class="stack">
<form class="panel stack" method="post" action="/platform/support/preview">@csrf
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Try it</span><h2>Test a question</h2></div></div>
<p class="hint">Checks which answer the assistant would choose. Tests are not saved in analytics.</p>
<div class="filters"><input type="search" name="q" required maxlength="300" value="{{ session('preview.q') }}" placeholder="How do I print a bill?" aria-label="Question to test" style="flex:1"><button class="btn soft"><i data-lucide="search"></i>Test</button></div>
@if(session('preview'))
@php($p=session('preview'))
<div class="notice {{ $p['title']?'success':'warn' }}"><i data-lucide="{{ $p['title']?'circle-check':'circle-alert' }}"></i><div class="stack-tight"><p>{{ $p['title']?'Answers with “'.$p['title'].'”':'No confident match. The fallback message and WhatsApp button are shown.' }}</p><p style="font-weight:500">Score {{ number_format($p['score']*100) }}% (needs {{ round(config('support.threshold')*100) }}%) · Understood words: {{ implode(', ',$p['tokens']) ?: 'none' }}</p></div></div>
@endif
</form>

<section class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Last 30 days</span><h2>Most answered questions</h2></div></div>
@forelse($top as $row)
@if($row->article)
<div class="stack-tight"><div style="display:flex;justify-content:space-between;gap:12px"><a class="link" href="/platform/support/articles/{{ $row->help_article_id }}">{{ $row->article->title }}</a><b style="font-variant-numeric:tabular-nums">{{ $row->total }}</b></div><div class="meter"><span style="width:{{ round($row->total/max(1,$top->max('total'))*100) }}%"></span></div></div>
@endif
@empty<x-empty icon="messages-square" title="No answered questions yet"/>@endforelse
</section>

<section class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Last 30 days</span><h2>Topics and WhatsApp</h2></div></div>
@if($topics)<div class="issue-list">@foreach($topics as $word=>$count)<span class="pill" data-tone="brand">{{ $word }} · {{ $count }}</span>@endforeach</div>@else<p class="hint">Topics appear after visitors ask questions.</p>@endif
@if($clicks->isNotEmpty())<div class="issue-list">@foreach($clicks as $source=>$count)<span class="pill" data-tone="success">{{ Str::headline($source) }} · {{ $count }}</span>@endforeach</div>@endif
</section>
</div>
</div>

<section class="panel sheet" id="unanswered">
<div class="sheet-head"><div><h2 style="font-size:var(--text-md)">Unanswered questions</h2><p>Grouped by meaning. Create an answer to teach the assistant, or dismiss questions that are out of scope.</p></div><span class="pill count">{{ $unanswered->count() }}</span></div>
<div class="records">
@forelse($unanswered as $row)
<div class="record"><div class="record-main"><span class="chip-icon" data-tone="accent"><i data-lucide="circle-help"></i></span><div><h3>{{ $row->sample }}</h3><p>Asked {{ $row->total }} {{ Str::plural('time',$row->total) }} · last {{ \Illuminate\Support\Carbon::parse($row->last_asked)->diffForHumans() }}</p></div></div>
<div class="actions"><a class="btn soft sm" href="/platform/support/articles/new?{{ http_build_query(['question'=>$row->sample,'resolve'=>$row->normalized]) }}"><i data-lucide="plus"></i>Create answer</a>
<form method="post" action="/platform/support/dismiss">@csrf<input type="hidden" name="normalized" value="{{ $row->normalized }}"><button class="btn ghost sm"><i data-lucide="x"></i>Dismiss</button></form></div></div>
@empty<x-empty icon="circle-check" title="No open questions">Every recent question matched an answer or was reviewed.</x-empty>@endforelse
</div>
<div class="sheet-note">Privacy: questions are stored without IP address, account or business. Emails, phone numbers and long numbers are removed before saving, and records are deleted after {{ \App\Models\BotEvent::RETENTION_DAYS }} days.</div>
</section>

<section class="panel sheet" id="categories">
<div class="sheet-head"><div><h2 style="font-size:var(--text-md)">Help Center categories</h2><p>Categories group answers in the Help Center and the assistant’s topic list.</p></div><a class="btn soft sm" href="/platform/support/articles"><i data-lucide="list-ordered"></i>All articles</a></div>
<div class="records">
@foreach($categories as $category)
<details class="record" style="display:block">
<summary style="padding:0"><span class="record-main"><span class="chip-icon"><i data-lucide="{{ $category->icon }}"></i></span><span><b>{{ $category->name }}</b><span class="hint" style="display:block;font-weight:500">/help/{{ $category->slug }} · {{ $category->articles_count }} {{ Str::plural('article',$category->articles_count) }} · position {{ $category->position }}</span></span></span></summary>
<form class="stack" method="post" action="/platform/support/categories/{{ $category->id }}" style="padding-top:12px">@csrf
@include('platform.help-category-fields',['category'=>$category])
<div class="form-actions"><button class="btn sm"><i data-lucide="check"></i>Save category</button></div>
</form>
@if(!$category->articles_count)<form method="post" action="/platform/support/categories/{{ $category->id }}" style="padding-top:8px">@csrf @method('DELETE')<button class="btn ghost sm danger"><i data-lucide="trash-2"></i>Delete empty category</button></form>@endif
</details>
@endforeach
</div>
<form class="stack" method="post" action="/platform/support/categories" style="padding:20px;border-top:1px solid var(--line)">@csrf
<h3 style="font-size:var(--text-md)">Add a category</h3>
@include('platform.help-category-fields',['category'=>null])
<div class="form-actions"><button class="btn sm"><i data-lucide="plus"></i>Add category</button></div>
</form>
</section>
</div></x-layout>
