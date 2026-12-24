<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LedgerAccount;
use App\Models\LedgerAllocation;
use App\Models\LedgerEntry;
use App\Models\StockReceipt;
use App\Models\Tenant;
use App\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Ledger
{
    public const TYPES = ['credit' => 'Credit', 'payment' => 'Payment', 'return' => 'Goods returned', 'discount' => 'Discount', 'refund' => 'Cash refund', 'increase' => 'Increase adjustment', 'decrease' => 'Decrease / credit note'];

    public static function amount($v): string
    {
        return (str_starts_with((string) $v, '-') ? '-' : '').Invoice::amount(ltrim((string) $v, '-'));
    }

    public static function minor($number): int
    {
        if (! preg_match('/^\d{1,12}(\.\d{1,2})?$/D', (string) $number)) {
            self::fail('Enter a positive amount with up to two decimals.');
        }
        [$whole,$part] = array_pad(explode('.', (string) $number), 2, '');

        return (int) $whole * 100 + (int) str_pad($part, 2, '0');
    }

    public static function fail(string $message): never
    {
        throw ValidationException::withMessages(['transaction' => $message]);
    }

    public static function log(string $action): void
    {
        $a = new Activity;
        $a->user_id = auth()->id();
        $a->action = $action;
        $a->save();
    }

    public function locked(callable $work)
    {
        return DB::transaction(function () use ($work) {
            $c = app(TenantContext::class);
            $t = Tenant::lockForUpdate()->findOrFail($c->id());
            $c->resolve(auth()->id(), $t->id);
            abort_unless(LedgerAccess::rules($t)['enabled'], 403);

            return $work($t);
        }, 3);
    }

    public function post(int $account, array $data, ?int $reverse = null): LedgerEntry
    {
        return $this->locked(function ($t) use ($account, $data, $reverse) {
            $a = LedgerAccount::lockForUpdate()->findOrFail($account);
            LedgerAccess::requireSide($t, $a->side);
            $kind = $reverse ? 'reversal' : $data['kind'];
            $ability = match ($kind) {
                'opening' => 'open'.ucfirst($a->side),'credit' => 'credit'.ucfirst($a->side),'payment' => 'pay'.ucfirst($a->side),'reversal' => 'ledgerReverse',default => 'ledgerAdjust'
            };
            Gate::authorize($ability, $t);
            if (! $a->active) {
                self::fail('Restore this account before posting.');
            }
            $existing = LedgerEntry::whereRequestKey($data['request_key'])->first();
            if ($existing) {
                abort_unless($existing->account_id === $a->id && $existing->user_id === auth()->id() && $existing->kind === $kind && $existing->reversal_of === $reverse && empty($data['evidence']), 409);

                return $existing;
            }
            if ($kind !== 'reversal') {
                LedgerAccess::check($t);
            }
            if ($kind === 'opening' && $a->entries()->exists()) {
                self::fail('Opening balance already recorded.');
            }
            if (isset($data['expected']) && (string) $data['expected'] !== (string) $a->balance) {
                self::fail('Balance changed. Refresh the account and confirm again.');
            }
            $e = new LedgerEntry;
            $e->account_id = $account;
            $e->user_id = auth()->id();
            $e->request_key = $data['request_key'];
            $e->kind = $kind;
            $e->posted_on = $data['posted_on'];
            $e->description = $data['description'] ?? 'Opening balance';
            $e->notes = $data['notes'] ?? null;
            $e->reference = $data['reference'] ?? null;
            $e->reason = $data['reason'] ?? null;
            if ($reverse) {
                $original = $a->entries()->lockForUpdate()->findOrFail($reverse);
                if ($original->reversal_of || $original->reversal()->exists() || $original->invoice_id || $original->receipt_id) {
                    self::fail('This entry is already reversed or belongs to a source document.');
                }
                if ($e->posted_on < $original->posted_on) {
                    self::fail('Reversal date cannot precede the original entry.');
                }
                $e->bucket = $original->bucket;
                $e->reversal_of = $reverse;
                $e->delta = -$original->delta;
                $e->method = $original->method;
                $e->description = 'Reversal of #'.$reverse;
                $this->release($original, $t);
            } else {
                $amount = self::minor($data['amount']);
                if (! $amount) {
                    self::fail('Amount must be greater than zero.');
                }
                $e->bucket = in_array($kind, ['opening', 'credit', 'payment'], true) ? $kind : 'adjustment';
                $e->delta = ($kind === 'opening' && ($data['direction'] ?? '') === 'advance' || in_array($kind, ['payment', 'discount', 'return', 'decrease'], true)) ? -$amount : $amount;
                if ($kind === 'payment') {
                    $e->method = $data['method'];
                }
                if ($e->bucket === 'adjustment' && ! $e->reason) {
                    self::fail('A reason is required for every adjustment.');
                }
                if ($e->delta > 0) {
                    $e->due_on = $data['due_on'] ?? ($a->days !== null ? CarbonImmutable::parse($e->posted_on)->addDays($a->days)->toDateString() : null);
                }
                if (! empty($data['invoice_id'])) {
                    Gate::authorize('collectPayments', $t);
                    abort_unless($kind === 'credit' && $a->side === 'customer', 403);
                    $bill = Invoice::whereIsSample(false)->lockForUpdate()->findOrFail($data['invoice_id']);
                    if (! $bill->balance_minor || $amount !== $bill->balance_minor || $a->balance < 0 || LedgerEntry::whereInvoiceId($bill->id)->exists() || empty($data['confirmed'])) {
                        self::fail('Confirm the exact remaining, unlinked invoice amount. Resolve advances first.');
                    }
                    $e->invoice_id = $bill->id;
                    $e->reference = $bill->number;
                    $e->posted_on = $bill->issued_on;
                    $e->due_on = $bill->due_on;
                }
                if (! empty($data['receipt_id'])) {
                    Gate::authorize('receiveStock', $t);
                    abort_unless($kind === 'credit' && $a->side === 'vendor', 403);
                    $receipt = StockReceipt::findOrFail($data['receipt_id']);
                    if (LedgerEntry::whereReceiptId($receipt->id)->exists() || empty($data['confirmed'])) {
                        self::fail('Confirm the purchase amount once for this delivery.');
                    }
                    $e->receipt_id = $receipt->id;
                    $e->reference = $receipt->number();
                }
                if ($kind === 'credit' && $a->limit_minor !== null && $a->balance + $amount > $a->limit_minor) {
                    $mode = $t->ledger_preferences['policy'] ?? 'warn';
                    if ($mode === 'block') {
                        self::fail('Credit limit exceeded. This business blocks further credit.');
                    }
                    if ($mode === 'override') {
                        Gate::authorize('ledgerOverride', $t);
                        if (empty($data['override_reason'])) {
                            self::fail('Credit limit exceeded. Supply the override reason.');
                        }
                        $e->override_reason = $data['override_reason'];
                    } else {
                        session()->flash('ledger_warning', 'Credit limit exceeded. Review the balance before extending further credit.');
                    }
                }
            }
            $this->append($a, $e);
            if (! $reverse) {
                $this->allocate($a, $e, $kind === 'payment' ? ($data['allocations'] ?? []) : []);
            } else {
                $this->rebalance($a);
            }

            return $e;
        });
    }

    private function append(LedgerAccount $a, LedgerEntry $e): void
    {
        if (abs($a->balance) > 8000000000000000000 - abs($e->delta)) {
            self::fail('Balance exceeds the supported range.');
        }
        $e->residual = $e->reversal_of ? 0 : $e->delta;
        $e->save();
        $a->balance += $e->delta;
        $a->last_on = max($a->last_on, $e->posted_on);
        $a->save();
        self::log('Khata #'.$a->id.' · '.$e->kind.' #'.$e->id);
    }

    private function allocate(LedgerAccount $a, LedgerEntry $e, array $manual): void
    {
        foreach ($manual as $id => $value) {
            if (! ctype_digit((string) $id)) {
                self::fail('Invalid allocation reference.');
            }
            if (! $value) {
                continue;
            }
            $charge = $a->entries()->findOrFail($id);
            $amount = self::minor($value);
            if ($amount <= 0 || $amount > $charge->residual || $amount > -$e->residual) {
                self::fail('Allocation exceeds the payment or open item.');
            }
            $this->match($charge, $e, $amount);
        }
        while ($e->residual != 0) {
            $positive = $e->residual > 0;
            $other = $a->entries()->where('residual', $positive ? '<' : '>', 0)->orderBy('posted_on')->orderBy('id')->first();
            if (! $other) {
                break;
            }
            $this->match($positive ? $e : $other, $positive ? $other : $e, min(abs($other->residual), abs($e->residual)));
        }
    }

    private function match(LedgerEntry $charge, LedgerEntry $offset, int $amount, ?InvoicePayment $existing = null): void
    {
        $link = new LedgerAllocation;
        $link->account_id = $charge->account_id;
        $link->charge_id = $charge->id;
        $link->offset_id = $offset->id;
        $link->amount = $amount;
        if ($charge->invoice_id) {
            if (! $existing) {
                Gate::authorize('collectPayments', app(TenantContext::class)->member()->tenant);
                if ($offset->kind !== 'payment' || $offset->posted_on < $charge->posted_on) {
                    self::fail('Linked invoices require an actual payment dated on or after issue.');
                }
                $bill = Invoice::lockForUpdate()->findOrFail($charge->invoice_id);
                if ($bill->balance_minor !== $charge->residual) {
                    self::fail('Reconcile the linked invoice before continuing.');
                }
                $bill->balance_minor -= $amount;
                if (! $bill->balance_minor) {
                    $bill->due_on = null;
                }
                $bill->save();
                $existing = new InvoicePayment;
                $existing->invoice_id = $bill->id;
                $existing->amount_minor = $amount;
                $existing->method = $offset->method;
                $existing->user_id = $offset->user_id;
                $existing->received_on = $offset->posted_on;
                $existing->request_key = (string) Str::uuid();
                $existing->save();
            }
            $link->payment_id = $existing->id;
        }
        $link->save();
        $charge->residual -= $amount;
        $charge->save();
        $offset->residual += $amount;
        $offset->save();
    }

    private function release(LedgerEntry $original, Tenant $tenant): void
    {
        foreach (LedgerAllocation::whereNull('released_at')->where(fn ($q) => $q->whereChargeId($original->id)->orWhere('offset_id', $original->id))->lazyById(100) as $link) {
            $other = LedgerEntry::findOrFail($link->charge_id === $original->id ? $link->offset_id : $link->charge_id);
            $other->residual += ($other->id === $link->charge_id ? 1 : -1) * $link->amount;
            $other->save();
            if ($link->payment_id) {
                Gate::authorize('collectPayments', $tenant);
                $payment = InvoicePayment::findOrFail($link->payment_id);
                $bill = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);
                $bill->balance_minor += $payment->amount_minor;
                $bill->due_on = $other->due_on;
                $bill->save();
                $payment->reversed_at = now();
                $payment->save();
            }
            $link->released_at = now();
            $link->save();
        }
        $original->residual = 0;
        $original->save();
    }

    private function rebalance(LedgerAccount $a): void
    {
        while (($offset = $a->entries()->where('residual', '<', 0)->oldest('posted_on')->oldest('id')->first()) && $a->entries()->where('residual', '>', 0)->exists()) {
            $this->allocate($a, $offset, []);
        }
    }

    public function fromCollection(Invoice $bill, InvoicePayment $payment): void
    {
        $charge = LedgerEntry::whereInvoiceId($bill->id)->lockForUpdate()->first();
        if (! $charge) {
            return;
        }
        $a = LedgerAccount::lockForUpdate()->findOrFail($charge->account_id);
        if ($charge->residual !== $payment->amount_minor + $bill->balance_minor) {
            self::fail('Invoice and ledger differ. Check the linked account.');
        }
        $e = new LedgerEntry;
        $e->account_id = $a->id;
        $e->user_id = $payment->user_id;
        $e->request_key = $payment->request_key;
        $e->kind = $e->bucket = 'payment';
        $e->description = 'Invoice collection';
        $e->reference = $bill->number;
        $e->method = $payment->method;
        $e->posted_on = $payment->received_on;
        $e->delta = -$payment->amount_minor;
        $this->append($a, $e);
        $this->match($charge, $e, $payment->amount_minor, $payment);
    }
}
