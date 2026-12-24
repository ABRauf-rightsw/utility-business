<?php

namespace App\Http\Middleware;

class LocalMarket
{
    public function handle($request, \Closure $next)
    {
        if (config('business.local_market')) {
            abort_unless(app()->environment(['local', 'testing']) && in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true) && in_array($request->getHost(), ['127.0.0.1', 'localhost', '[::1]'], true), 403);
        }

        return $next($request);
    }
}
