{{-- Floating support assistant. The chat script loads only when the launcher is used. --}}
<div class="support-bot" data-support-bot data-name="{{ \App\Services\SupportSettings::get('bot_name') }}">
<button type="button" class="bot-launch" data-bot-open aria-expanded="false" aria-controls="support-panel" aria-label="Open support chat">
<span class="bot-launch-icon" aria-hidden="true"><i data-lucide="messages-square"></i></span><span class="bot-launch-label">Need help?</span><span class="bot-dot" hidden></span>
</button>
<section id="support-panel" class="bot-panel" role="dialog" aria-modal="false" aria-label="{{ \App\Services\SupportSettings::get('bot_name') }}" hidden></section>
</div>
