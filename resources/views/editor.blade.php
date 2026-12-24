<x-layout title="Article editor"><div class="page">
<x-page-head :title="$post->exists?'Edit article':'New article'" eyebrow="Editorial" back="/platform/posts" backLabel="Blog manager"/>
<form class="editor-layout" method="post" enctype="multipart/form-data">@csrf
<div class="panel stack">
<label>Article title<input class="title-input" required name="title" maxlength="160" value="{{old('title',$post->title)}}" placeholder="A clear, specific headline"></label>
<label>Article text<textarea name="body" rows="20" required maxlength="50000">{{old('body',$post->body)}}</textarea></label>
</div>
<aside class="panel stack">
<h2 style="font-size:var(--text-md)">Publishing</h2>
<x-status :value="$post->published_at?'Published':'Draft'" :tone="$post->published_at?'success':'info'"/>
<label>Category<input required name="category" maxlength="60" value="{{old('category',$post->category)}}"></label>
@if($post->cover)<img class="cover" src="/blog/{{$post->slug}}/cover" alt="Current cover">@endif
<x-upload name="cover" label="Cover image"/>
<div class="stack-tight" style="display:flex;flex-direction:column-reverse"><button class="btn soft" name="mode" value="draft">{{$post->published_at?'Unpublish and save draft':'Save draft'}}</button><button class="btn" name="mode" value="publish"><i data-lucide="send"></i>Publish</button></div>
</aside></form></div></x-layout>
