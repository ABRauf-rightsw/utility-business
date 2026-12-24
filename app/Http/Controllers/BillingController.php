<?php

namespace App\Http\Controllers;

use App\Models\AccessGrant;
use App\Models\Activity;
use App\Models\Membership;
use App\Models\PaymentAccount;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingController
{
    public function accounts()
    {
        return view('payment-accounts', ['accounts' => PaymentAccount::orderBy('id')->get()]);
    }

    public function save(Request $request, PaymentAccount $account)
    {
        $data = $request->validate(['title' => 'required|string|max:100', 'number' => ['required', 'string', 'max:42', 'regex:/^(?:\+?[0-9][0-9 -]{6,23}[0-9]|PK\d{2}[A-Z]{4}[A-Z0-9]{16})$/i'], 'active' => 'sometimes|boolean']);
        $number = strtoupper(str_replace([' ', '-'], '', $data['number']));
        if (strlen(ltrim($number, '+')) < 8) {
            throw ValidationException::withMessages(['number' => 'Check the receiving account number.']);
        }
        $account->number = $number;
        $account->title = $data['title'];
        $account->active = $request->boolean('active');
        $account->save();

        return back()->with('notice', $account->provider.' settings saved.');
    }

    public function show(TenantContext $context)
    {
        return view('subscription', [
            'tenant' => $context->member()->tenant,
            'plans' => SubscriptionPlan::published(),
            'accounts' => PaymentAccount::whereActive(true)->orderBy('id')->get(),
            'pending' => SubscriptionRequest::whereStatus('pending')->exists(),
            'grants' => AccessGrant::latest('id')->paginate(10, ['id', 'label', 'starts_at', 'ends_at'], 'access_page')->withQueryString(),
            'history' => SubscriptionRequest::latest('id')->paginate(10)]);
    }

    public function submit(Request $request, TenantContext $context)
    {
        $data = $request->validate([
            'plan' => 'required|string|max:80', 'account' => 'required|string|max:100',
            'reference' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9 -]+$/i'],
            'paid_on' => 'required|date_format:Y-m-d|before_or_equal:'.now('Asia/Karachi')->toDateString()]);
        $ref = strtoupper(str_replace([' ', '-'], '', $data['reference']));
        if (strlen($ref) < 4) {
            throw ValidationException::withMessages(['reference' => 'Enter the transaction reference on your receipt.']);
        }
        DB::transaction(function () use ($context, $data, $ref, $request) {
            $tenant = Tenant::lockForUpdate()->findOrFail($context->id());
            $member = Membership::lockForUpdate()->findOrFail($context->member()->id);
            abort_unless($tenant->status === 'active' && $member->enabled && $member->role === 'owner' && $member->user_id == $request->user()->id && $member->tenant_id == $tenant->id, 403);
            if (SubscriptionRequest::whereStatus('pending')->exists()) {
                throw ValidationException::withMessages(['plan' => 'A transfer is already awaiting review.']);
            }
            $plan = SubscriptionPlan::whereKey((int) $data['plan'])->whereActive(true)->whereCurrency('PKR')->sharedLock()->get()->first(fn ($p) => $p->option() === $data['plan']);
            $account = PaymentAccount::whereKey((int) $data['account'])->whereActive(true)->sharedLock()->get()->first(fn ($a) => $a->option() === $data['account']);
            if (! $account || ! $plan) {
                throw ValidationException::withMessages(['plan' => 'The plan or payment account changed. Contact support if you already transferred funds.']);
            }
            $key = hash_hmac('sha256', $account->id.'|'.$ref, config('app.key'));

            $row = new SubscriptionRequest;
            $row->requested_by = $request->user()->id;
            $row->subscription_plan_id = $plan->id;
            $row->plan_name = $plan->name;
            $row->months = $plan->months;
            $row->price_minor = $plan->price_minor;
            $row->payment_account_id = $account->id;
            $row->destination = $account->destination();
            $row->reference = $data['reference'];
            $row->reference_key = $key;
            $row->paid_on = $data['paid_on'];
            try {
                $row->save();
            } catch (UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['reference' => 'This transfer cannot be submitted again. Contact support for help.']);
            }
            $this->log($row, 'submitted');
        }, 3);

        return back()->with('notice', 'Transfer submitted for verification. Please do not pay again.');
    }

    public function queue(Request $request)
    {
        $status = $request->validate(['status' => 'sometimes|in:pending,approved,rejected'])['status'] ?? 'pending';

        return view('subscription-queue', ['status' => $status, 'history' => SubscriptionRequest::queue()->with(['tenant', 'requester'])->whereStatus($status)->latest('id')->paginate(15)->withQueryString()]);
    }

    public function review(Request $request, int $id, TenantContext $context)
    {
        $data = $request->validate(['decision' => 'required|in:approved,rejected',
            'confirmed' => 'required_if:decision,approved|accepted_if:decision,approved',
            'amount' => ['required_if:decision,approved', 'nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'reason' => 'required_if:decision,rejected|nullable|string|max:240']);
        $tenantId = SubscriptionRequest::queue()->findOrFail($id)->tenant_id;
        $context->reviewBilling($tenantId, function () use ($tenantId, $data, $id, $request) {
            DB::transaction(function () use ($tenantId, $data, $id, $request) {
                $tenant = Tenant::lockForUpdate()->findOrFail($tenantId);
                $row = SubscriptionRequest::lockForUpdate()->findOrFail($id);
                abort_unless($row->status === 'pending', 409);
                abort_if($row->requested_by == $request->user()->id || Membership::whereTenantId($tenantId)->whereUserId($request->user()->id)->exists(), 403);
                if ($data['decision'] === 'approved') {
                    abort_unless($tenant->status === 'active', 409);
                    [$whole,$fraction] = array_pad(explode('.', $data['amount']), 2, '');
                    $minor = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
                    if ($minor !== (int) $row->price_minor) {
                        throw ValidationException::withMessages(['amount' => 'Amount received must equal the requested plan price.']);
                    }
                    $start = $tenant->available() ? $tenant->expires_at : now()->toImmutable();
                    $end = $start->setTimezone($tenant->timezone)->addMonthsNoOverflow($row->months)->utc();
                    $row->received_minor = $minor;
                    $row->starts_at = $start;
                    $row->ends_at = $end;
                    $tenant->expires_at = $end;
                    $tenant->subscription_plan_id = $row->subscription_plan_id;
                    $tenant->save();
                } else {
                    $row->reason = $data['reason'];
                    $row->reference_key = null;
                }
                $row->pending_slot = null;
                $row->reviewed_by = $request->user()->id;
                $row->reviewed_at = now();
                $row->status = $data['decision'];
                $row->save();
                $this->log($row, $row->status);
            }, 3);
        });

        return back()->with('notice', 'Subscription request '.$data['decision'].'.');
    }

    private function log(SubscriptionRequest $row, string $action): void
    {
        $event = new Activity;
        $event->user_id = auth()->id();
        $event->action = "Subscription #{$row->id} {$action} · {$row->plan_name}";
        $event->save();
    }
}
