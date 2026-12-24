<x-layout title="Page not found" description="The page you requested does not exist or has moved." :noindex="true">
<section class="page-intro"><div class="wrap stack" style="gap:16px">
<span class="eyebrow">Error 404</span>
<h1 class="page-heading">We could not find that page.</h1>
<p style="max-width:56ch;font-size:var(--text-md)">The address may be mistyped, or the page may have moved. Search the Help Center or go back to a page below.</p>
<form class="help-search" role="search" action="/help" method="get" style="background:var(--surface);border-color:var(--line-2)">
<label class="sr-only" for="missing-q">Search the Help Center</label>
<input id="missing-q" name="q" type="search" maxlength="120" placeholder="Search the Help Center" style="color:var(--ink)">
<button class="btn"><i data-lucide="search"></i><span>Search</span></button>
</form>
</div></section>
<section class="help-section"><div class="wrap help-grid">
<a class="help-card" href="/"><span class="chip-icon" aria-hidden="true"><i data-lucide="house"></i></span><h2>Home</h2><p>Inventory, invoices and customer khata for shops in Pakistan.</p></a>
<a class="help-card" href="/pricing"><span class="chip-icon" aria-hidden="true"><i data-lucide="tags"></i></span><h2>Pricing</h2><p>Compare the published subscription plans in PKR.</p></a>
<a class="help-card" href="/help"><span class="chip-icon" aria-hidden="true"><i data-lucide="life-buoy"></i></span><h2>Help Center</h2><p>Guides for registration, stock, invoices and billing.</p></a>
<a class="help-card" href="/support/whatsapp?from=help" target="_blank" rel="noopener nofollow"><span class="chip-icon" aria-hidden="true"><i data-lucide="message-circle"></i></span><h2>WhatsApp support</h2><p>Message our team at {{ \App\Services\SupportSettings::whatsappDisplay() }}.</p></a>
</div></section>
</x-layout>
