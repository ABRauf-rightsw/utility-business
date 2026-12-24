<x-layout title="Website copy"><div class="page narrow">
<x-page-head :title="$page->title" eyebrow="Website page" description="Save a draft to keep editing privately, or publish to update the public page." back="/platform#pages" backLabel="Platform console"/>
<form class="panel stack" method="post">@csrf
<label>Page text<textarea required rows="16" name="body">{{old('body',$page->draft??$page->body)}}</textarea></label>
<div class="form-actions"><button class="btn soft" name="mode" value="draft">Save draft</button><button class="btn" name="mode" value="publish"><i data-lucide="send"></i>Publish</button></div></form></div></x-layout>
