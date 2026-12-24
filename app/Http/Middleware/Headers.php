<?php

namespace App\Http\Middleware;

use App\Services\PublicSeo;
use App\Services\SeoMeta;
use Illuminate\Support\ViewErrorBag;

class Headers
{
    public function handle($request, \Closure $next)
    {
        // Laravel flashes invalid input across requests. Never repopulate it in another workspace.
        $scope = $request->route('business');
        $previous = $request->session()->get('form_workspace');
        if ($previous !== $scope && ($previous !== null || $scope !== null)) {
            $request->session()->forget(['_old_input', 'errors', 'notice']);
            view()->share('errors', new ViewErrorBag);
        }
        if (! $request->isMethodSafe() && $scope !== null) {
            $request->session()->flash('form_workspace', $scope);
        }
        $response = $next($request);
        $h = $response->headers;
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('X-Frame-Options', 'DENY');
        $private = $request->user() || PublicSeo::privatePage();
        if (! app()->isLocal() || ! file_exists(public_path('hot'))) {
            // Google Analytics origins are added only when a measurement ID is configured, and never on private pages.
            $ga = ! $private && PublicSeo::analyticsId() !== null;
            $script = $ga ? " script-src 'self' https://www.googletagmanager.com; connect-src 'self' https://*.google-analytics.com https://*.analytics.google.com https://www.googletagmanager.com;" : '';
            $img = $ga ? ' https://*.google-analytics.com https://www.googletagmanager.com' : '';
            $h->set('Content-Security-Policy', "default-src 'self';{$script} style-src 'self' 'unsafe-inline'; img-src 'self' data:{$img}; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
        }
        if ($private) {
            $h->set('Cache-Control', 'private, no-store');
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($request->is('support/*')) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif (SeoMeta::noindex() || ($request->is('help') && $request->filled('q'))) {
            $h->set('X-Robots-Tag', 'noindex, follow');
        }

        return $response;
    }
}
