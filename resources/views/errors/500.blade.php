{{-- Standalone so it renders even when the database, cache or asset build is unavailable. --}}
@php
try { $wa = \App\Services\SupportSettings::whatsappUrl(); } catch (\Throwable) { $wa = 'https://wa.me/'.\App\Services\SupportSettings::DEFAULTS['whatsapp_number']; }
@endphp
<!doctype html><html lang="en-PK"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow"><title>Something went wrong · Utility Businesses</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font:16px/1.6 system-ui,'Segoe UI',sans-serif;background:#f8f6f0;color:#15201c}main{max-width:520px;display:grid;gap:14px}small{font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#b76308}h1{margin:0;font-size:2rem;line-height:1.1}p{margin:0;color:#545a52}nav{display:flex;flex-wrap:wrap;gap:10px}a{display:inline-flex;padding:10px 16px;border-radius:10px;background:#0d7258;color:#fff;font-weight:700;text-decoration:none}a+a{background:#fff;color:#15201c;border:1px solid #d2cbbb}@media(prefers-color-scheme:dark){body{background:#07110e;color:#eef3f0}p{color:#a9bdb4}a+a{background:#0c1714;color:#eef3f0;border-color:#2a3a34}}</style></head>
<body><main><small>Error 500</small><h1>Something went wrong on our side.</h1><p>Wait a moment and try again. If the problem continues, contact our support team on WhatsApp and tell us what you were doing.</p>
<nav><a href="/">Go to the home page</a><a href="{{ $wa }}" rel="noopener nofollow">WhatsApp support</a></nav></main></body></html>
