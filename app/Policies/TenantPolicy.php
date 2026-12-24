<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;

class TenantPolicy
{
    public function manage(User $user, Tenant $tenant): bool
    {
        $m = app(TenantContext::class)->member();

        return $m->user_id == $user->id && $m->tenant_id == $tenant->id && $m->role === 'owner' && $tenant->available();
    }
}
