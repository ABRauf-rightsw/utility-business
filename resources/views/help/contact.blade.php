{{-- Support contact band shared by the Help Center pages. --}}
@php($support=\App\Services\SupportSettings::all())
<aside class="help-contact" aria-labelledby="help-contact-title">
<span class="chip-icon" data-tone="accent" aria-hidden="true"><i data-lucide="headset"></i></span>
<h2 id="help-contact-title">Still need help?</h2>
<p>Message our support team on WhatsApp at {{ \App\Services\SupportSettings::whatsappDisplay() }}@if($support['support_hours']) ({{ $support['support_hours'] }})@endif. Describe the screen and what you expected. Never send your password or payment PIN.</p>
<div class="actions">
<a class="btn wa-btn" href="/support/whatsapp?from={{ $from ?? 'help' }}" target="_blank" rel="noopener nofollow"><i data-lucide="message-circle"></i>Chat on WhatsApp</a>
@if(\App\Services\SupportSettings::botVisible(false))<button type="button" class="btn soft" data-open-assistant><i data-lucide="messages-square"></i>Ask the assistant</button>@endif
<a class="btn ghost" style="--btn-fg:#e3ece8" href="/contact"><i data-lucide="mail"></i>Send a message</a>
</div>
</aside>
