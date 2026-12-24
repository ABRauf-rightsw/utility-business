<?php

namespace App\Http\Middleware;

use App\Models\Membership;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified;

// Owner-assigned logins can enter their assigned workspace without claiming
// that the employee has verified the address or granting platform access.
class WorkspaceIdentity extends EnsureEmailIsVerified
{
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        $user = $request->user();
        if ($user && ! $user->hasVerifiedEmail() && ! $user->platform_role) {
            $assigned = Membership::whereUserId($user->id)->whereRole('employee')->where('owner_provisioned', true);
            if ($request->route('business') !== null) {
                $assigned->whereTenantId((int) $request->route('business'));
            }
            if ($assigned->exists()) {
                abort_unless($assigned->where('enabled', true)->exists(), 403);

                return $next($request);
            }
        }

        return parent::handle($request, $next, $redirectToRoute);
    }
}
