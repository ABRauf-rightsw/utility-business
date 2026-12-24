<?php

namespace App;

use App\Models\Membership;
use Illuminate\Support\Facades\Gate;

class TenantContext
{
    private ?Membership $member = null;

    private ?int $reviewId = null;

    public function reviewBilling(int $tenant, \Closure $callback): void
    {
        Gate::authorize('billing');
        abort_if($this->member || $this->reviewId, 403);
        $this->reviewId = $tenant;
        try {
            $callback();
        } finally {
            $this->reviewId = null;
        }
    }

    public function resolveBilling(int $user, int $tenant): void
    {
        $this->clear();
        $member = Membership::with('tenant')->whereUserId($user)->whereTenantId($tenant)->firstOrFail();
        abort_unless($member->enabled && $member->role === 'owner' && $member->tenant->status === 'active', 403);
        $this->member = $member;
    }

    public function resolve(int $user, int $tenant): void
    {
        $this->member = null;
        $member = Membership::with('tenant')->where('user_id', $user)->where('tenant_id', $tenant)->firstOrFail();
        abort_unless($member->enabled && in_array($member->role, ['owner', 'employee'], true) && $member->tenant->available(), 403);
        $this->member = $member;
    }

    public function member(): Membership
    {
        return $this->member ?? throw new \LogicException('Tenant context missing');
    }

    public function id(): int
    {
        return $this->reviewId ?? $this->member()->tenant_id;
    }

    public function clear(): void
    {
        $this->member = null;
    }
}
