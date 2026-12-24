{{-- Reserved advertising position for public content pages. Renders nothing until ads are enabled with a valid publisher ID and slot. --}}
@props(['unit' => null, 'label' => 'Advertisement'])
@php($client = config('ads.client'))
@if(config('ads.enabled') && is_string($client) && preg_match('/^ca-pub-\d{16}$/', $client) && is_string($unit) && preg_match('/^\d{6,12}$/', $unit) && ! \App\Services\PublicSeo::privatePage() && ! auth()->check())
<aside class="ad-slot" aria-label="{{ $label }}" data-ad-client="{{ $client }}" data-ad-slot="{{ $unit }}"></aside>
@endif
