<?php

namespace App\Providers;

use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        foreach (array_keys(Membership::ABILITIES) as $ability) {
            Gate::define($ability, function (User $user, Tenant $tenant) use ($ability) {
                $member = app(TenantContext::class)->member();

                return $member->tenant_id == $tenant->id && $member->user_id == $user->id && $tenant->available() && $member->allows($ability);
            });
        }
        Paginator::defaultView('components.pager');
        Gate::define('platform', fn (User $u) => in_array($u->platform_role, ['super', 'reviewer'], true));
        Gate::define('billing', fn (User $u) => $u->platform_role === 'super');
        Gate::define('publish', fn (User $u) => $u->platform_role === 'super');
        // The public assistant answers from published help content. Limits stop scripted abuse.
        RateLimiter::for('support-bot', fn (Request $request) => [Limit::perMinute(20)->by($request->ip()), Limit::perDay(300)->by($request->ip())]);
    }
}
