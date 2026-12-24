<?php

namespace App\Http\Middleware;

use App\TenantContext;

class BusinessAccess
{
    public function handle($request, \Closure $next)
    {
        $context = app(TenantContext::class);
        try {
            if ($request->routeIs('subscription.*')) {
                $context->resolveBilling($request->user()->id, (int) $request->route('business'));
            } else {
                $context->resolve($request->user()->id, (int) $request->route('business'));

            }

            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
