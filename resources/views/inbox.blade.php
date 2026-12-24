<x-layout title="Contact messages"><div class="page medium">
<x-page-head title="Contact messages" eyebrow="Inbox" description="Messages are stored encrypted and shown only to super admins." back="/platform" backLabel="Platform console" :count="$messages->total()"/>
<section class="panel sheet">
@forelse($messages as $item)
<article class="message"><div class="between"><div class="person"><span class="avatar"><i data-lucide="mail" style="width:16px;height:16px"></i></span><b>{{Crypt::decryptString($item->email)}}</b></div><span class="hint">{{$item->created_at}} UTC</span></div><p>{{Crypt::decryptString($item->message)}}</p></article>
@empty<x-empty icon="inbox" title="No messages yet.">Messages sent from the Contact page appear here.</x-empty>@endforelse
@if($messages->hasPages())<div class="sheet-foot">{{$messages->links()}}</div>@endif
</section></div></x-layout>
