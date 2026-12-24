<?php

namespace App\Http\Controllers;

use App\Models\AccessGrant;
use App\Models\Activity;
use App\Models\Membership;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BusinessAccessController
{
    public function show(Tenant $tenant, TenantContext $context)
    {
        $context->reviewBilling($tenant->id, function () use ($tenant, &$data) {
            $data = [
                'grants' => AccessGrant::with('actor')->latest('id')->paginate(10),
                'pending' => SubscriptionRequest::whereStatus('pending')->exists(),
                'version' => $this->version($tenant),
            ];
        });

        return view('platform.access', $data + [
            'tenant' => $tenant,
            'owner' => $this->owner($tenant)->user,
            'plans' => SubscriptionPlan::published(),
            'lastPlan' => SubscriptionPlan::find($tenant->subscription_plan_id),
        ]);
    }

    private function owner(Tenant $tenant): Membership
    {
        abort_unless($tenant->status === 'active', 409);
        abort_if(Membership::whereTenantId($tenant->id)->whereUserId(auth()->id())->exists(), 403);

        return Membership::with('user')->whereTenantId($tenant->id)->whereRole('owner')->whereEnabled(true)
            ->whereHas('user', fn ($q) => $q->whereNotNull('email_verified_at'))->firstOrFail();
    }

    private function version(Tenant $tenant): string
    {
        return implode('-', [$tenant->id, $tenant->expires_at?->timestamp, $tenant->subscription_plan_id, AccessGrant::max('id')]);
    }

    public function update(Request $request, Tenant $tenant, TenantContext $context)
    {
        $data = $request->validate([
            'access' => 'required|string|max:80',
            'version' => 'required|string|max:100',
            'reason' => 'required|string|max:240',
            'confirm' => 'accepted',
        ]);
        $context->reviewBilling($tenant->id, function () use ($tenant, $data) {
            DB::transaction(function () use ($tenant, $data) {
                $business = Tenant::lockForUpdate()->findOrFail($tenant->id);
                $this->owner($business);
                if ($this->version($business) !== $data['version']) {
                    throw ValidationException::withMessages(['access' => 'Access changed. Review the latest dates before submitting again.']);
                }
                if (SubscriptionRequest::whereStatus('pending')->exists()) {
                    throw ValidationException::withMessages(['access' => 'Review the pending transfer first.']);
                }
                $now = now()->toImmutable();
                $plan = null;
                if ($data['access'] === 'trial') {
                    if ($business->available() && $business->subscription_plan_id) {
                        throw ValidationException::withMessages(['access' => 'A trial cannot replace an active or scheduled subscription.']);
                    }
                    $start = $now;
                    $end = $now->addDays(14);
                } else {
                    $plan = SubscriptionPlan::whereKey((int) $data['access'])->whereActive(true)->whereCurrency('PKR')->sharedLock()->first();
                    if (! $plan || $plan->option() !== $data['access']) {
                        throw ValidationException::withMessages(['access' => 'Choose a current subscription plan.']);
                    }
                    $start = $business->available() ? $business->expires_at : $now;
                    $end = $start->timezone($business->timezone)->addMonthsNoOverflow($plan->months)->utc();
                }
                $grant = new AccessGrant;
                $grant->user_id = auth()->id();
                $grant->subscription_plan_id = $plan?->id;
                $grant->label = $plan?->name ?? '14-day trial reset';
                $grant->previous_expiry = $business->expires_at;
                $grant->starts_at = $start;
                $grant->ends_at = $end;
                $grant->reason = $data['reason'];
                $grant->save();

                $business->subscription_plan_id = $plan?->id;
                $business->expires_at = $end;
                $business->save();

                $event = new Activity;
                $event->user_id = auth()->id();
                $event->action = 'Admin access #'.$grant->id.' · '.$grant->label.' until '.$end->timezone($business->timezone)->format('d M Y H:i T');
                $event->save();
            }, 3);
        });

        return redirect('/platform/access/'.$tenant->id)->with('notice', 'Business access updated. No payment was recorded.');
    }
}
