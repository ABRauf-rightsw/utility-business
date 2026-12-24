<?php

namespace App\Services;

use App\Models\AccessGrant;
use App\Models\LedgerAccount;
use App\Models\LedgerConfig;
use App\Models\LedgerEntry;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LedgerAccess
{
    public const DEFAULTS = ['enabled' => true, 'reports' => true, 'exports' => true, 'customer' => 0, 'vendor' => 0, 'monthly' => 0];

    public static function rules(Tenant $tenant): array
    {
        $global = LedgerConfig::findOrFail(1)->rules;
        $planId = $tenant->subscription_plan_id;
        if ($planId) {
            $terms = SubscriptionRequest::whereStatus('approved');
            $grants = AccessGrant::whereNotNull('subscription_plan_id');
            $now = now();
            $effective = (clone $terms)->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->latest('starts_at')->value('subscription_plan_id')
                ?? (clone $grants)->where('starts_at', '<=', $now)->where('ends_at', '>', $now)->latest('starts_at')->value('subscription_plan_id');
            if ($effective || $terms->exists() || $grants->exists()) {
                $planId = $effective;
            }
        }
        $plan = $planId ? SubscriptionPlan::findOrFail($planId)->ledger_access : null;
        $rules = self::DEFAULTS;
        foreach ([$global, $plan, $tenant->ledger_access] as $layer) {
            foreach ($layer ?? [] as $key => $value) {
                if (is_bool(self::DEFAULTS[$key])) {
                    $rules[$key] = $rules[$key] && $value;
                } elseif ($value > 0) {
                    $rules[$key] = $rules[$key] ? min($rules[$key], $value) : $value;
                }
            }
        }

        return $rules;
    }

    public static function visible(Tenant $tenant): bool
    {
        return $tenant->available() && Gate::any(['ledgerCustomer', 'ledgerVendor'], $tenant) && self::rules($tenant)['enabled'];
    }

    public static function sides(Tenant $tenant): array
    {
        return array_values(array_filter(['customer', 'vendor'], fn ($s) => Gate::allows('ledger'.ucfirst($s), $tenant)));
    }

    public static function requireSide(Tenant $tenant, string $side): void
    {
        abort_unless(in_array($side, self::sides($tenant), true), 403);
    }

    public static function check(Tenant $t, ?string $side = null): void
    {
        abort_unless($t->available() && $t->id === app(TenantContext::class)->id(), 403);
        $r = self::rules($t);
        abort_unless($r['enabled'], 403);
        if ($side && $r[$side] && LedgerAccount::whereSide($side)->count() >= $r[$side]) {
            throw ValidationException::withMessages(['limit' => 'The account limit has been reached.']);
        }
        if (! $side && $r['monthly'] && LedgerEntry::where('created_at', '>=', now($t->timezone)->startOfMonth()->utc())->count() >= $r['monthly']) {
            throw ValidationException::withMessages(['limit' => 'The monthly entry limit has been reached.']);
        }
    }
}
