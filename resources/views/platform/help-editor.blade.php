@php($a=$article)
<x-layout :title="$a?'Edit help article':'New help article'"><div class="page">
<x-page-head :title="$a?'Edit help article':'New help article'" eyebrow="Super Admin · Support" back="/platform/support/articles" backLabel="Help Center articles">
@if($a?->isPublished())<a class="btn soft" href="{{ $a->url() }}" target="_blank" rel="noopener"><i data-lucide="external-link"></i>View article</a>@endif
</x-page-head>
@if($prefill)<div class="notice" style="margin-bottom:16px"><i data-lucide="lightbulb"></i><p>Visitors asked: “{{ $prefill }}”. Write the answer, then publish. Matching unanswered questions are marked as resolved.</p></div>@endif
<form class="editor-layout" method="post" action="{{ $a?'/platform/support/articles/'.$a->id:'/platform/support/articles/new' }}">@csrf
@if($resolve)<input type="hidden" name="resolve" value="{{ $resolve }}">@endif
<div class="stack">
<div class="panel stack">
<label>Question<input class="title-input" name="title" required minlength="5" maxlength="150" value="{{ old('title',$a?->title ?? $prefill) }}" placeholder="How do I print an invoice?"></label>
<label>Short answer<textarea name="answer" rows="4" required maxlength="1000">{{ old('answer',$a?->answer) }}</textarea><small class="hint">Plain text shown in the assistant, FAQ and article summary. Use {plans} to insert the live subscription prices.</small></label>
<label>Full article <small class="hint">optional · Markdown: ## heading, - list, **bold**, [link](/pricing). HTML is not allowed.</small><textarea name="body" rows="16" maxlength="20000">{{ old('body',$a?->body) }}</textarea></label>
</div>
<div class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Matching</span><h2>How visitors ask this</h2></div></div>
<label>Question variations <small class="hint">one per line, including Roman Urdu</small><textarea name="variations" rows="6" maxlength="3000" placeholder="how to print bill&#10;invoice kaise print karein">{{ old('variations',$a?->variations ?? $prefill) }}</textarea></label>
<label>Keywords <small class="hint">comma separated</small><input name="keywords" maxlength="500" value="{{ old('keywords',$a?->keywords) }}" placeholder="print, invoice, bill, receipt"></label>
</div>
<div class="panel stack">
<div class="panel-title" style="margin:0"><div><span class="eyebrow">Search engines</span><h2>Search appearance</h2></div></div>
<label>SEO title <small class="hint">optional, up to 70 characters</small><input name="seo_title" maxlength="70" value="{{ old('seo_title',$a?->seo_title) }}"></label>
<label>Meta description <small class="hint">optional, up to 170 characters. The short answer is used when empty.</small><textarea name="seo_description" rows="2" maxlength="170">{{ old('seo_description',$a?->seo_description) }}</textarea></label>
<label class="switch-row"><input type="checkbox" name="noindex" value="1" @checked(old('noindex',$a?->noindex))><span>Hide this article from search engines<small>Adds noindex and removes it from the sitemap. It does not make the article private.</small></span></label>
</div>
</div>
<aside class="panel stack">
<h2 style="font-size:var(--text-md)">Publishing</h2>
<x-status :value="$a?->isPublished()?'Published':'Draft'"/>
<label>Category<select name="help_category_id" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('help_category_id',$a?->help_category_id)==$category->id)>{{ $category->name }}</option>@endforeach</select></label>
<label>Address<input name="slug" maxlength="120" pattern="[a-z0-9]+(-[a-z0-9]+)*" value="{{ old('slug',$a?->slug) }}" placeholder="created from the question"></label>
<label>Position<input name="position" type="number" min="0" max="999" value="{{ old('position',$a?->position ?? 0) }}"></label>
<label class="switch-row"><input type="checkbox" name="in_bot" value="1" @checked(old('in_bot',$a?->in_bot ?? true))><span>Use in the assistant</span></label>
<label class="switch-row"><input type="checkbox" name="suggested" value="1" @checked(old('suggested',$a?->suggested))><span>Suggest when the chat opens</span></label>
<label class="switch-row"><input type="checkbox" name="is_faq" value="1" @checked(old('is_faq',$a?->is_faq))><span>Show on the FAQ page</span></label>
<div class="stack-tight" style="display:flex;flex-direction:column-reverse"><button class="btn soft" name="status" value="draft">{{ $a?->isPublished()?'Unpublish and save draft':'Save draft' }}</button><button class="btn" name="status" value="published"><i data-lucide="send"></i>{{ $a?->isPublished()?'Update':'Publish' }}</button></div>
</aside>
</form>
@if($a)
<form method="post" action="/platform/support/articles/{{ $a->id }}" class="panel" style="margin-top:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">@csrf @method('DELETE')
<p class="hint">Deleting removes the article from the Help Center and the assistant. Past analytics keep the question text only.</p>
<button class="btn ghost sm danger"><i data-lucide="trash-2"></i>Delete article</button>
</form>
@endif
</div></x-layout>
