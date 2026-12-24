<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CollectInvoice
{
    public function __construct(private TenantContext $context) {}

    public function record(int $id, array $input): void
    {
        $tenant = $this->context->member()->tenant;
        Gate::authorize('collectPayments', $tenant);
        $today = now($tenant->timezone)->toDateString();
        $data = Validator::make($input, [
            'request_key' => 'required|uuid',
            'mode' => 'required|in:full,partial,credit',
            'amount' => ['exclude_unless:mode,partial', 'required', 'regex:/^\d{1,16}(\.\d{1,2})?$/'],
            'method' => ['exclude_if:mode,credit', 'required', Rule::in(array_keys(InvoicePayment::METHODS))],
            'due_on' => 'nullable|date_format:Y-m-d',
            'received_on' => 'nullable|date_format:Y-m-d|before_or_equal:'.$today,
            'expected' => ['required', 'regex:/^(unknown|[0-9]{1,18})$/'],
        ])->validate();
        DB::transaction(function () use ($data, $id, $today, $tenant) {
            Tenant::whereKey($tenant->id)->lockForUpdate()->firstOrFail();
            $bill = Invoice::lockForUpdate()->findOrFail($id);
            abort_if($bill->is_sample && ! (app()->environment(['local', 'testing']) && (config('business.local_market') || app()->environment('testing'))), 403);
            $existing = InvoicePayment::withoutGlobalScope('confirmed')->whereRequestKey($data['request_key'])->first();
            if ($existing) {
                abort_unless(! $existing->reversed_at && $existing->invoice_id == $id && $existing->user_id == auth()->id(), 409);

                return;
            }
            if ((string) ($bill->balance_minor ?? 'unknown') !== (string) $data['expected'] || $bill->balance_minor === 0) {
                throw ValidationException::withMessages(['amount' => 'Balance changed. Refresh the invoice before recording another payment.']);
            }
            $remaining = $bill->balance_minor ?? $bill->total_minor;
            $amount = $remaining;
            if ($data['mode'] === 'credit') {
                if ($bill->balance_minor !== null || ! $remaining) {
                    throw ValidationException::withMessages(['mode' => 'Credit can only be opened once on a positive invoice.']);
                }
                $amount = 0;
            } elseif ($data['mode'] === 'partial') {
                [$whole,$part] = array_pad(explode('.', $data['amount']), 2, '');
                $amount = (int) $whole * 100 + (int) str_pad($part, 2, '0');
                if (! $amount || $amount >= $remaining) {
                    throw ValidationException::withMessages(['amount' => 'Enter less than the outstanding balance or choose Paid in full.']);
                }
            }
            $due = $bill->due_on ?? $data['due_on'] ?? null;
            if ($amount < $remaining && (! $due || $due < $bill->issued_on)) {
                throw ValidationException::withMessages(['due_on' => 'Set a due date on or after the invoice date.']);
            }
            $bill->balance_minor = $remaining - $amount;
            $bill->due_on = $bill->balance_minor > 0 ? $due : null;
            $bill->save();
            if ($amount > 0) {
                $payment = new InvoicePayment;
                $payment->invoice_id = $bill->id;
                $payment->user_id = auth()->id();
                $payment->amount_minor = $amount;
                $payment->method = $data['method'];
                $payment->request_key = $data['request_key'];
                $payment->received_on = $data['received_on'] ?? $today;
                if ($payment->received_on < $bill->issued_on) {
                    throw ValidationException::withMessages(['received_on' => 'Payment cannot precede the invoice.']);
                }
                $payment->save();
                app(Ledger::class)->fromCollection($bill, $payment);
            }
            $event = new Activity;
            $event->user_id = auth()->id();
            $event->action = ($amount ? 'Recorded '.$tenant->currency.' '.Invoice::amount($amount).' via '.InvoicePayment::METHODS[$data['method']] : 'Opened customer credit').' · '.$bill->number;
            $event->save();
        }, 3);
    }
}
