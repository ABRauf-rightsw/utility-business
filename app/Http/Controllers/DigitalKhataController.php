<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\LedgerAccount;
use App\Models\LedgerAllocation;
use App\Models\LedgerEntry;
use App\Models\StockReceipt;
use App\Services\CompressedImages;
use App\Services\Ledger;
use App\Services\LedgerAccess;
use App\Services\LedgerDocuments;
use App\Services\LedgerMessages;
use App\Services\LedgerReports;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DigitalKhataController
{
    private function scope(?string $ability = null): array
    {
        $t = app(TenantContext::class)->member()->tenant;
        $rules = LedgerAccess::rules($t);
        abort_unless($rules['enabled'], 403);
        if ($ability) {
            Gate::authorize($ability, $t);
        }
        $sides = LedgerAccess::sides($t);
        abort_if(! $sides && $ability !== 'ledgerSettings', 403);

        return ['tenant' => $t, 'rules' => $rules, 'sides' => $sides, 'base' => '/workspace/'.$t->id.'/digital-khata', 'book' => new LedgerReports($t), 'today' => now($t->timezone)->toDateString()];
    }

    private function account(int $id, array $ctx): LedgerAccount
    {
        return LedgerAccount::whereIn('side', $ctx['sides'])->findOrFail($id);
    }

    public function dashboard()
    {
        $ctx = $this->scope();
        extract($ctx);
        if (Gate::denies('ledgerDashboard', $tenant)) {
            return redirect($base.'/accounts/'.$sides[0]);
        }
        $stats = [];
        $ranks = [];
        $series = [];
        foreach ($sides as $side) {
            $q = LedgerAccount::whereSide($side);
            $entries = LedgerEntry::whereIn('account_id', (clone $q)->select('id'));
            $stats[$side] = (clone $q)->selectRaw('COUNT(CASE WHEN active=1 THEN 1 END) as active_count,COALESCE(SUM(CASE WHEN balance>0 THEN balance ELSE 0 END),0) as outstanding,COALESCE(SUM(CASE WHEN balance<0 THEN -balance ELSE 0 END),0) as advances')->first();
            $stats[$side]->overdue = (clone $entries)->where('due_on', '<', $today)->where('residual', '>', 0)->sum('residual');
            $stats[$side]->paid = -(clone $entries)->wherePostedOn($today)->whereBucket('payment')->sum('delta');
            $ranks[$side] = (clone $q)->where('balance', '>', 0)->orderByDesc('balance')->limit(5)->get();
            foreach (['daily' => 7, 'monthly' => 6] as $period => $length) {
                $day = now($tenant->timezone)->toImmutable();
                $start = $period === 'daily' ? $day->subDays(6) : $day->startOfMonth()->subMonths(5);
                $key = $period === 'daily' ? 'posted_on' : 'substr(posted_on,1,7)';
                $trends = (clone $entries)->where('posted_on', '>=', $start->toDateString())->selectRaw("$key as stamp,SUM(delta) as change_amount,SUM(CASE WHEN bucket='payment' THEN -delta ELSE 0 END) as paid,SUM(CASE WHEN bucket='credit' THEN delta ELSE 0 END) as credit")->groupByRaw($key)->get()->keyBy('stamp');
                $running = $stats[$side]->outstanding - $stats[$side]->advances - $trends->sum('change_amount');
                for ($i = 0; $i < $length; $i++) {
                    $point = $period === 'daily' ? $start->addDays($i) : $start->addMonths($i);
                    $row = $trends->get($point->format($period === 'daily' ? 'Y-m-d' : 'Y-m'));
                    $running += $row?->change_amount ?? 0;
                    $series[$period][$side][] = ['label' => $point->format($period === 'daily' ? 'D' : 'M'), 'paid' => $row?->paid ?? 0, 'credit' => $row?->credit ?? 0, 'balance' => $running];
                }
            }
        }
        $all = LedgerEntry::whereIn('account_id', LedgerAccount::whereIn('side', $sides)->select('id'))->with('account:id,name,side');
        $recent = (clone $all)->latest('id')->limit(6)->get();
        $late = (clone $all)->where('residual', '>', 0)->where('due_on', '<', $today)->orderBy('due_on')->limit(5)->get();
        $upcoming = $all->where('residual', '>', 0)->where('due_on', '>=', $today)->orderBy('due_on')->limit(5)->get();

        return view('digital.dashboard', $ctx + compact('stats', 'ranks', 'series', 'recent', 'late', 'upcoming'));
    }

    public function accounts(Request $r)
    {
        $ctx = $this->scope();
        extract($ctx);
        $f = $book->input($r);
        $side = $r->route('side') ?? $f['side'] ?? $sides[0];
        LedgerAccess::requireSide($tenant, $side);
        $reminders = $r->routeIs('digital.reminders');
        $q = $book->filterAccounts($book->accounts($side), $f);
        match ($f['status'] ?? '') {
            'open' => $q->where('balance', '>', 0),'settled' => $q->whereBalance(0),'advance' => $q->where('balance', '<', 0),'overdue' => $q->whereHas('entries', fn ($e) => $book->due($e, 'late')),'limit' => $q->whereColumn('balance', '>', 'limit_minor'),default => null
        };
        if (! empty($f['due']) || ($reminders && ($f['status'] ?? '') !== 'limit')) {
            $q->whereHas('entries', fn ($e) => $book->due($e, $f['due'] ?? 'all'));
        }
        if (isset($f['from'])) {
            $q->where('last_on', '>=', $f['from']);
        }
        if (isset($f['to'])) {
            $q->where('last_on', '<=', $f['to']);
        }
        match ($f['sort'] ?? '') {
            'balance' => $q->orderByDesc('balance'),'last' => $q->orderByDesc('last_on'),'due' => $q->orderBy('next_due'),default => $q->orderBy('name')
        };
        $rows = $q->orderBy('id')->paginate(15)->withQueryString();
        $source = null;
        if (! $reminders && $side === 'customer' && $r->filled('invoice')) {
            Gate::authorize('collectPayments', $tenant);
            $source = Invoice::whereIsSample(false)->where('balance_minor', '>', 0)->findOrFail($r->integer('invoice'));
        } elseif (! $reminders && $side === 'vendor' && $r->filled('delivery')) {
            Gate::authorize('receiveStock', $tenant);
            $source = StockReceipt::findOrFail($r->integer('delivery'));
        }

        return view('digital.accounts', $ctx + compact('side', 'rows', 'reminders', 'source'));
    }

    public function lookup(Request $r)
    {
        $ctx = $this->scope();
        extract($ctx);
        $f = $r->validate(['side' => 'required|in:vendor,customer', 'q' => 'nullable|string|max:100', 'source' => 'nullable|in:invoice,delivery']);
        $side = $f['side'];
        LedgerAccess::requireSide($tenant, $side);
        $term = $f['q'] ?? '';
        if (isset($f['source'])) {
            Gate::authorize('open'.ucfirst($side), $tenant);
            if ($side === 'customer') {
                Gate::authorize('viewInvoices', $tenant);

                return Invoice::whereIsSample(false)->where('customer', 'like', "%$term%")->select('customer as name', 'customer_phone as phone')->distinct()->limit(12)->get();
            }
            Gate::authorize('receiveStock', $tenant);

            return StockReceipt::where('supplier', 'like', "%$term%")->select('supplier as name')->distinct()->limit(12)->get();
        }

        return $book->filterAccounts(LedgerAccount::whereSide($side)->whereActive(true), $f)->orderBy('name')->limit(15)->get(['id', 'name', 'phone', 'balance', 'limit_minor', 'side'])->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'phone' => $a->phone, 'balance' => (string) $a->balance, 'limit' => $a->limit_minor === null ? null : (string) $a->limit_minor]);
    }

    private function party(Request $r): array
    {
        $data = $r->validate(['name' => 'required|string|max:150', 'phone' => ['nullable', 'regex:/^\+?[0-9 -]{7,19}$/'], 'whatsapp' => ['nullable', 'regex:/^\+?[0-9 -]{7,19}$/'], 'company' => 'nullable|string|max:150', 'email' => 'nullable|email|max:200', 'address' => 'nullable|string|max:500', 'notes' => 'nullable|string|max:1500', 'limit' => 'nullable|string|max:16', 'days' => 'nullable|integer|min:0|max:3650']);
        foreach (['phone', 'whatsapp'] as $key) {
            if (! empty($data[$key])) {
                $data[$key] = LedgerMessages::number($data[$key]);
            }
        }
        $data['identity_key'] = hash('sha256', mb_strtolower(Str::squish($data['name'])).'|'.($data['phone'] ?? ''));
        $data['limit_minor'] = isset($data['limit']) ? Ledger::minor($data['limit']) : null;
        unset($data['limit']);

        return $data;
    }

    public function saveAccount(Request $r, Ledger $ledger)
    {
        $ctx = $this->scope();
        extract($ctx);
        $id = $r->route('account');
        $data = $this->party($r);
        $open = [];
        if (! $id) {
            $open = $r->validate(['side' => 'required|in:customer,vendor', 'request_key' => 'required|uuid', 'amount' => 'nullable|string|max:16', 'direction' => 'required|in:none,due,advance', 'posted_on' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today, 'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:posted_on', 'inactive' => 'sometimes|boolean']);
        }
        $account = $ledger->locked(function ($t) use ($data, $id, $open, $ledger, $ctx) {
            $a = $id ? $this->account($id, $ctx) : new LedgerAccount;
            $side = $id ? $a->side : $open['side'];
            LedgerAccess::requireSide($t, $side);
            Gate::authorize($id ? 'ledgerSettings' : 'open'.ucfirst($side), $t);
            if (! $id) {
                if ($found = LedgerAccount::whereRequestKey($open['request_key'])->first()) {
                    abort_unless($found->user_id === auth()->id() && $found->side === $side, 409);

                    return $found;
                }
                LedgerAccess::check($t, $side);
                $a->user_id = auth()->id();
                $a->side = $side;
                $a->request_key = $open['request_key'];
            }
            if (LedgerAccount::whereSide($side)->whereIdentityKey($data['identity_key'])->when($id, fn ($q) => $q->where('id', '<>', $id))->exists()) {
                Ledger::fail('This name and number are already registered. Use the existing account.');
            }
            $a->forceFill($data)->save();
            Ledger::log(($id ? 'Updated' : 'Opened').' '.$side.' khata #'.$a->id);
            if (! $id && $open['direction'] !== 'none') {
                if (empty($open['amount'])) {
                    Ledger::fail('Enter the opening amount.');
                }
                $ledger->post($a->id, ['kind' => 'opening'] + $open);
            }
            if (! $id && ! empty($open['inactive'])) {
                Gate::authorize('ledgerArchive', $t);
                $a->active = false;
                $a->save();
            }

            return $a;
        });

        return redirect($base.'/account/'.$account->id);
    }

    public function archive(Request $r, Ledger $ledger)
    {
        $ctx = $this->scope('ledgerArchive');
        $ledger->locked(function ($t) use ($r, $ctx) {
            Gate::authorize('ledgerArchive', $t);
            $a = $this->account((int) $r->route('account'), $ctx);
            $a->active = (bool) $r->validate(['active' => 'required|boolean'])['active'];
            $a->save();
            Ledger::log(($a->active ? 'Restored' : 'Archived').' khata #'.$a->id);
        });

        return back();
    }

    public function record(Request $r, Ledger $ledger, CompressedImages $images)
    {
        $ctx = $this->scope();
        extract($ctx);
        $data = $r->validate(['account' => 'required|integer|min:1', 'kind' => ['required', Rule::in(array_keys(Ledger::TYPES))], 'amount' => 'required|string|max:16', 'expected' => ['required', 'regex:/^-?\d{1,19}$/'], 'method' => ['nullable', 'required_if:kind,payment', Rule::in(array_keys(InvoicePayment::METHODS))], 'request_key' => 'required|uuid', 'posted_on' => 'required|date_format:Y-m-d|after_or_equal:1000-01-01|before_or_equal:'.$today, 'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:posted_on', 'description' => 'nullable|required_if:kind,credit|string|max:500', 'reference' => 'nullable|string|max:100', 'reason' => 'nullable|string|max:500', 'notes' => 'nullable|string|max:1500', 'override_reason' => 'nullable|string|max:500', 'allocations' => 'nullable|array|max:100', 'allocations.*' => 'nullable|string|max:16', 'invoice_id' => 'nullable|integer|min:1', 'receipt_id' => 'nullable|integer|min:1', 'confirmed' => 'sometimes|accepted', 'evidence' => CompressedImages::RULE]);
        if (empty($data['description'])) {
            $data['description'] = Ledger::TYPES[$data['kind']];
        }
        $images->replace($r->file('evidence'), 'evidence', fn () => $ledger->post((int) $data['account'], $data));

        return redirect($base.'/account/'.$data['account'])->with('notice', 'Entry recorded.');
    }

    public function reverse(Request $r, Ledger $ledger)
    {
        $ctx = $this->scope('ledgerReverse');
        $e = LedgerEntry::findOrFail($r->route('entry'));
        $data = $r->validate(['reason' => 'required|string|max:500', 'request_key' => 'required|uuid', 'corrected' => 'nullable|string|max:16', 'corrected_description' => 'nullable|string|max:500', 'override_reason' => 'nullable|string|max:500']);
        $ledger->locked(function ($tenant) use ($data, $e, $ctx, $ledger) {
            $correct = isset($data['corrected']);
            $key = $data['request_key'];
            if (LedgerEntry::whereRequestKey($key)->where('reversal_of', $e->id)->whereUserId(auth()->id())->exists()) {
                return;
            }
            if ($correct && ($e->kind === 'opening' || $e->kind === 'payment' && LedgerAllocation::whereOffsetId($e->id)->whereNotNull('payment_id')->exists())) {
                Ledger::fail('Use a reversal followed by a separate entry for opening balances or linked invoice payments.');
            }
            $ledger->post($e->account_id, ['posted_on' => $correct ? $e->posted_on : $ctx['today']] + $data, $e->id);
            if ($correct) {
                $ledger->post($e->account_id, ['request_key' => (string) Str::uuid(), 'posted_on' => $e->posted_on, 'kind' => $e->kind, 'amount' => $data['corrected'], 'reason' => $data['reason'], 'override_reason' => $data['override_reason'] ?? null, 'method' => $e->method, 'description' => $data['corrected_description'] ?? $e->description, 'reference' => 'Correction #'.$e->id, 'due_on' => $e->due_on]);
            }
        });

        return back()->with('notice', isset($data['corrected']) ? 'Reversal and correction posted.' : 'Reversal posted.');
    }

    public function evidence(Request $r, CompressedImages $images)
    {
        $ctx = $this->scope();
        $entry = LedgerEntry::findOrFail($r->route('entry'));
        $this->account($entry->account_id, $ctx);

        return $images->serve($entry->evidence);
    }

    public function report(Request $r, LedgerDocuments $documents)
    {
        $ctx = $this->scope();
        extract($ctx);
        $f = $book->input($r);
        $receipt = $account = null;
        $advanced = $r->routeIs('digital.reports');
        if ($advanced) {
            Gate::authorize('ledgerReports', $tenant);
            abort_unless($rules['reports'], 403);
        } elseif ($r->route('entry')) {
            $receipt = LedgerEntry::whereKind('payment')->findOrFail($r->route('entry'));
            $account = $this->account($receipt->account_id, $ctx);
        } elseif ($r->route('account')) {
            $account = $this->account((int) $r->route('account'), $ctx);
        } else {
            $f['view'] = 'entries';
        }

        if (isset($f['export'])) {
            Gate::authorize('ledgerExport', $tenant);
            abort_unless($rules['exports'], 403);

            return DB::transaction(function () use ($book, $f, $sides, $account, $receipt, $documents) {
                $report = $book->report($f, $sides, $account, $receipt);

                return $documents->make($book, $report, $f['export']);
            });
        }
        $report = $book->report($f, $sides, $account, $receipt);
        $rows = (clone $report['q'])->paginate(20)->withQueryString();
        $open = $account ? $account->entries()->where('residual', '>', 0)->orderBy('posted_on')->orderBy('id')->paginate(10, ['*'], 'items')->withQueryString() : null;
        if ($account) {
            $account = $book->accounts($account->side)->findOrFail($account->id);
        }

        return view('digital.report', $ctx + compact('report', 'rows', 'account', 'open', 'advanced', 'receipt'));
    }

    public function settings(Request $r)
    {
        $ctx = $this->scope('ledgerSettings');
        if ($r->isMethod('post')) {
            $t = $ctx['tenant'];
            $t->ledger_preferences = $r->validate(['language' => 'required|in:en,ur,roman', 'frequency' => 'required|integer|min:0|max:90', 'policy' => 'required|in:warn,block,override', 'sender' => 'nullable|string|max:120', 'contact' => 'nullable|string|max:80', 'reminder' => 'nullable|string|max:1000', 'confirmation' => 'nullable|string|max:1000']);
            $t->save();
            Ledger::log('Changed Digital Khata settings');

            return back()->with('notice', 'Preferences saved.');
        }

        return view('digital.settings', $ctx);
    }

    public function message(Request $r)
    {
        $ctx = $this->scope('ledgerRemind');
        $a = $this->account((int) $r->route('account'), $ctx);

        return app(Ledger::class)->locked(function ($tenant) use ($r, $a, $ctx) {
            Gate::authorize('ledgerRemind', $tenant);

            return LedgerMessages::initiate($tenant, $this->account($a->id, $ctx), $r->validate(['payment' => 'nullable|integer|min:1', 'statement' => 'sometimes|boolean']));
        });
    }
}
