<?php

namespace App\Services;

use App\Models\InvoicePayment;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LedgerReports
{
    public const VIEWS = ['entries' => 'All transactions', 'day' => 'Daily Roznamcha', 'summary' => 'Opening and closing balances', 'aging' => 'Outstanding aging', 'open' => 'Outstanding accounts', 'settled' => 'Settled accounts', 'advance' => 'Advance balances', 'due' => 'Due items', 'payment' => 'Payment history', 'credit' => 'Credit activity', 'methods' => 'Payment methods', 'adjustment' => 'Adjustments and reversals'];

    public const PERIODS = ['all' => 'All dates', 'today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'previous_week' => 'Last week', 'month' => 'This month', 'previous_month' => 'Last month', 'quarter' => 'This quarter', 'year' => 'This year', 'custom' => 'Custom dates'];

    public const DUE = ['all' => 'All open items', 'late' => 'Overdue', 'today' => 'Due today', 'tomorrow' => 'Tomorrow', 'week' => 'Next seven days', 'month' => 'Next thirty days'];

    public string $today;

    public function __construct(public Tenant $tenant)
    {
        $this->today = now($tenant->timezone)->toDateString();
    }

    public function accounts(string $side)
    {
        $d = $this->today;

        return LedgerAccount::whereSide($side)->withMin(['entries as next_due' => fn ($q) => $q->where('residual', '>', 0)], 'due_on')
            ->withSum(['entries as overdue' => fn ($q) => $q->where('residual', '>', 0)->where('due_on', '<', $d)], 'residual')
            ->withMax(['entries as last_payment' => fn ($q) => $q->whereKind('payment')->whereDoesntHave('reversal')], 'posted_on')
            ->withMax(['entries as last_credit' => fn ($q) => $q->whereKind('credit')->whereDoesntHave('reversal')], 'posted_on')
            ->withSum(['entries as opening' => fn ($q) => $q->whereBucket('opening')], 'delta')
            ->withSum(['entries as credits' => fn ($q) => $q->whereBucket('credit')], 'delta')
            ->withSum(['entries as payments' => fn ($q) => $q->whereBucket('payment')], 'delta')
            ->withSum(['entries as adjustments' => fn ($q) => $q->whereBucket('adjustment')], 'delta')
            ->withMax('reminders as reminded', 'created_at');
    }

    public function filterAccounts($q, array $f)
    {
        if ($term = $f['q'] ?? null) {
            $q->where(fn ($s) => $s->where('name', 'like', "%$term%")->orWhere('phone', 'like', "%$term%")->orWhere('company', 'like', "%$term%"));
        }
        if (isset($f['active'])) {
            $q->where('active', $f['active']);
        }
        if (! empty($f['account'])) {
            $q->whereKey($f['account']);
        }

        return $q;
    }

    public function dates(array $f): array
    {
        $d = CarbonImmutable::parse($this->today);
        [$from,$to] = match ($f['period'] ?? 'all') {
            'today' => [$d, $d],'yesterday' => [$d->subDay(), $d->subDay()],
            'week' => [$d->startOfWeek(1), $d],'previous_week' => [$d->subWeek()->startOfWeek(1), $d->startOfWeek(1)->subDay()],
            'month' => [$d->startOfMonth(), $d],'previous_month' => [$d->startOfMonth()->subMonth(), $d->startOfMonth()->subDay()],
            'quarter' => [$d->startOfQuarter(), $d],'year' => [$d->startOfYear(), $d],
            'custom' => [CarbonImmutable::parse($f['from'] ?? '1900-01-01'), CarbonImmutable::parse($f['to'] ?? $this->today)],
            default => [CarbonImmutable::parse('1000-01-01'), $d]
        };
        if ($from > $to) {
            Ledger::fail('Choose an end date after the start date.');
        }

        return [$from->toDateString(), $to->toDateString()];
    }

    public function input(Request $r): array
    {
        return $r->validate(['view' => ['nullable', Rule::in(array_keys(self::VIEWS))], 'side' => 'nullable|in:customer,vendor', 'q' => 'nullable|string|max:120', 'active' => 'nullable|boolean', 'account' => 'nullable|integer|min:1', 'kind' => ['nullable', Rule::in([...array_keys(Ledger::TYPES), 'opening', 'reversal'])], 'method' => ['nullable', Rule::in(array_keys(InvoicePayment::METHODS))], 'period' => ['nullable', Rule::in(array_keys(self::PERIODS))], 'due' => ['nullable', Rule::in(array_keys(self::DUE))], 'day' => 'nullable|date_format:Y-m-d', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'status' => 'nullable|in:pending,settled,partial,reversed,overdue,advance,open,limit', 'sort' => 'nullable|in:name,balance,last,due', 'export' => 'nullable|in:pdf,xlsx,print']);
    }

    public function due($q, string $due)
    {
        $today = $this->today;
        $d = CarbonImmutable::parse($today);
        $q->where('residual', '>', 0);

        return match ($due) {
            'late' => $q->where('due_on', '<', $today),'today' => $q->where('due_on', $today),'tomorrow' => $q->where('due_on', $d->addDay()->toDateString()),
            'week','month' => $q->whereBetween('due_on', [$today, $d->addDays($due === 'week' ? 7 : 30)->toDateString()]),default => $q
        };
    }

    public function report(array $f, array $sides, ?LedgerAccount $account = null, ?LedgerEntry $receipt = null): array
    {
        $view = $receipt ? 'receipt' : ($account ? 'statement' : ($f['view'] ?? 'entries'));
        $d = $this->today;
        [$from,$to] = $this->dates($f);
        if ($view === 'day') {
            $from = $to = $f['day'] ?? $d;
        }
        if ($receipt) {
            $from = $to = $receipt->posted_on;
        }
        if ($account) {
            $f = ['account' => $account->id];
        }
        if (! empty($f['side'])) {
            LedgerAccess::requireSide($this->tenant, $f['side']);
            $sides = [$f['side']];
        }
        $term = $f['q'] ?? '';
        $accounts = LedgerAccount::whereIn('side', $sides);
        $byEntry = in_array($view, ['entries', 'credit', 'payment', 'adjustment', 'methods', 'due', 'statement', 'receipt']);
        $this->filterAccounts($accounts, $byEntry ? array_diff_key($f, ['q' => 1]) : $f);
        $base = LedgerEntry::whereIn('account_id', (clone $accounts)->select('id'));
        $q = clone $base;
        $totals = [];
        $meta = [];
        $money = [];
        $cols = [];
        if (! $byEntry) {
            if (in_array($view, ['summary', 'day'])) {
                $roll = $q->where('posted_on', '<=', $to)->select('account_id')->selectRaw("SUM(CASE WHEN posted_on < ? THEN delta ELSE 0 END) AS previous,
SUM(CASE WHEN posted_on >= ? AND bucket='credit' THEN delta ELSE 0 END) as credit,
SUM(CASE WHEN posted_on >= ? AND bucket='payment' THEN -delta ELSE 0 END) as paid,
SUM(CASE WHEN posted_on >= ? AND bucket IN ('opening','adjustment') THEN delta ELSE 0 END) as adjustments,
SUM(delta) as closing,MAX(posted_on) as latest", [$from, $from, $from, $from])->groupBy('account_id');
                $q = $accounts->joinSub($roll, 'roll', fn ($j) => $j->on('ledger_accounts.id', '=', 'roll.account_id'))->where(fn ($s) => $s->where('closing', '<>', 0)->orWhere('latest', '>=', $from));
                $cols = ['name' => 'Account', 'side' => 'Side', 'previous' => 'Previous', 'credit' => 'Credit', 'paid' => 'Jama', 'adjustments' => 'Opening / adjustments', 'closing' => 'Remaining'];
                $money = ['previous', 'credit', 'paid', 'adjustments', 'closing'];
            } elseif ($view === 'aging') {
                $roll = $q->where('residual', '>', 0)->select('account_id')->groupBy('account_id');
                $cols = ['name' => 'Account', 'side' => 'Side'];
                $last = $d;
                foreach (['current' => 'Not overdue', 'a30' => '1–30 days', 'a60' => '31–60 days', 'a90' => '61–90 days', 'older' => 'Over 90 days'] as $key => $label) {
                    $start = match ($key) {
                        'a30' => 30,'a60' => 60,'a90' => 90,default => 0
                    };
                    $cut = CarbonImmutable::parse($d)->subDays($start)->toDateString();
                    $test = match ($key) {
                        'current' => 'due_on IS NULL OR due_on >= ?','older' => 'due_on < ?',default => 'due_on < ? AND due_on >= ?'
                    };
                    $roll->selectRaw("SUM(CASE WHEN $test THEN residual ELSE 0 END) as $key", $start ? [$last, $cut] : [$last]);
                    $last = $cut;
                    $money[] = $key;
                    $cols[$key] = $label;
                }
                $q = $accounts->joinSub($roll, 'roll', fn ($j) => $j->on('ledger_accounts.id', '=', 'roll.account_id'));
            } else {
                $q = $accounts->where('balance', match ($view) {
                    'settled' => '=','advance' => '<',default => '>'
                }, 0);
                $cols = ['name' => 'Account', 'side' => 'Side', 'phone' => 'Mobile', 'last_on' => 'Last entry', 'balance' => 'Balance'];
                $money = ['balance'];
            }
            $q->orderBy('name')->orderBy('ledger_accounts.id');
        } else {
            if ($view === 'due') {
                $this->due($q, $f['due'] ?? 'all');
                $q->orderBy('due_on');
            } else {
                $q->whereBetween('posted_on', [$from, $to]);
            }
            if ($view === 'credit' || $view === 'payment') {
                $q->whereBucket($view);
            }
            if ($view === 'methods') {
                $q->whereBucket('payment');
            }
            if ($view === 'adjustment') {
                $q->where(fn ($s) => $s->whereBucket('adjustment')->orWhereNotNull('reversal_of'));
            }
            if ($term !== '') {
                $q->where(fn ($s) => $s->where('ledger_entries.reference', 'like', "%$term%")->orWhere('ledger_entries.id', ctype_digit($term) ? $term : 0)->orWhereHas('account', fn ($a) => $this->filterAccounts($a, ['q' => $term])));
            }
            foreach (['method', 'kind'] as $key) {
                if (! empty($f[$key])) {
                    $q->where($key, $f[$key]);
                }
            }
            match ($f['status'] ?? '') {
                'pending' => $q->where('residual', '>', 0)->whereColumn('residual', 'delta'),
                'partial' => $q->where('residual', '>', 0)->whereColumn('residual', '<', 'delta'),
                'open' => $q->where('residual', '>', 0),'overdue' => $this->due($q, 'late'),
                'advance' => $q->where('residual', '<', 0),'settled' => $q->whereResidual(0)->whereNull('reversal_of')->whereDoesntHave('reversal'),
                'reversed' => $q->whereHas('reversal'),default => null
            };
            if ($view === 'methods') {
                $q->join('ledger_accounts as a', 'a.id', '=', 'ledger_entries.account_id')->select('a.side', 'method')->selectRaw('SUM(-delta) as paid')->groupBy('a.side', 'method')->orderBy('a.side')->orderBy('method');
                $cols = ['side' => 'Side', 'method' => 'Payment method', 'paid' => 'Total payments'];
                $money = ['paid'];
            } else {
                $q->with(['account:id,name,side,phone,whatsapp,balance,active', 'actor:id,name'])->withExists(['reversal', 'evidence']);
                $cols = ['id' => 'ID', 'posted_on' => 'Date', 'name' => 'Account', 'side' => 'Side', 'kind' => 'Type', 'reference' => 'Reference', 'description' => 'Description', 'delta' => 'Signed amount', 'method' => 'Method', 'status' => 'Status', 'actor' => 'Recorded by', 'time' => 'Logged'];
                $money = ['delta'];
                if ($view === 'due') {
                    $cols += ['due_on' => 'Due date', 'residual' => 'Outstanding'];
                    $money = ['residual'];
                }
                if ($account) {
                    $opening = (clone $base)->where('posted_on', '<', $from)->sum('delta');
                    if ($receipt) {
                        $q->whereKey($receipt->id);
                        $opening = (clone $base)->where(fn ($s) => $s->where('posted_on', '<', $from)->orWhere(fn ($r) => $r->wherePostedOn($from)->where('id', '<', $receipt->id)))->sum('delta');
                    }
                    $meta = ['Opening' => $opening];
                    $cols = ['id' => 'ID', 'posted_on' => 'Date', 'reference' => 'Reference', 'kind' => 'Type', 'description' => 'Details', 'credit' => $account->side === 'customer' ? 'Udhaar' : 'Purchases', 'paid' => 'Payment', 'adjustments' => 'Opening / adj.', 'running' => 'Balance', 'method' => 'Method'];
                    $money = ['credit', 'paid', 'adjustments', 'running'];
                    $q->selectRaw("CASE WHEN bucket='credit' THEN delta ELSE 0 END as credit,CASE WHEN bucket='payment' THEN -delta ELSE 0 END as paid,CASE WHEN bucket IN ('opening','adjustment') THEN delta ELSE 0 END as adjustments, CAST(? AS SIGNED) + SUM(delta) OVER(ORDER BY posted_on,id ROWS UNBOUNDED PRECEDING) as running", [(int) $opening]);
                    $q->orderBy('posted_on')->orderBy('id');
                } else {
                    $q->latest('posted_on')->latest('id');
                }
            }
        }
        $sumCols = array_diff($money, ['running']);
        if ($sumCols) {
            $fields = implode(',', array_map(fn ($c) => "COALESCE(SUM($c),0) as $c", $sumCols));
            $totals = (array) DB::query()->fromSub((clone $q)->reorder()->toBase(), 'ledger_rows')->selectRaw($fields)->first();
        }
        if (in_array($view, ['summary', 'day', 'open'], true)) {
            $col = $view === 'open' ? 'balance' : 'closing';
            foreach (DB::query()->fromSub((clone $q)->reorder()->toBase(), 'positions')->selectRaw("side,SUM(CASE WHEN $col>0 THEN $col ELSE 0 END) AS gross")->groupBy('side')->get() as $position) {
                $meta[$position->side === 'customer' ? 'Receivables' : 'Payables'] = $position->gross;
            }
        }
        if ($account) {
            $meta['Closing'] = $meta['Opening'] + $totals['credit'] - $totals['paid'] + $totals['adjustments'];
        }
        $title = $receipt ? 'Payment receipt #'.$receipt->id : ($account ? 'Account statement' : self::VIEWS[$view]);
        $period = in_array($view, ['aging', 'open', 'settled', 'advance', 'due']) ? 'Current balances · '.$d : ($from === '1000-01-01' ? 'Through '.$to : $from.' – '.$to);

        return compact('q', 'view', 'cols', 'money', 'totals', 'meta', 'title', 'period', 'account', 'receipt');
    }

    public function cells($row, array $report): array
    {
        $result = [];
        foreach ($report['cols'] as $key => $label) {
            $value = $row->getAttributes()[$key] ?? null;
            if ($row instanceof LedgerEntry && $report['view'] !== 'methods') {
                $value = match ($key) {
                    'name' => $row->account->name,'side' => $row->account->side,'actor' => $row->actor->name,'time' => $row->created_at->timezone($this->tenant->timezone)->format('d M Y H:i'),'status' => $row->status($this->today),
                    'description' => implode(' · ', array_filter([$row->description, $row->reason, $row->override_reason, $row->notes])),
                    'kind' => ($row->kind === 'reversal' ? 'Reversal #'.$row->reversal_of : ucfirst($row->kind)),default => $value
                };
            }
            if ($key === 'method') {
                $value = InvoicePayment::METHODS[$value] ?? '—';
            }
            $result[] = in_array($key, $report['money']) ? Ledger::amount($value) : ($value ?? '—');
        }

        return $result;
    }
}
