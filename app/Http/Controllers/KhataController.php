<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Services\CollectInvoice;
use App\Services\KhataExport;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class KhataController
{
    public function index(Request $request, TenantContext $context)
    {
        $tenant = $context->member()->tenant;
        Gate::authorize('collectPayments', $tenant);
        $data = $request->validate(['q' => 'nullable|string|max:100', 'view' => 'nullable|in:open,overdue,paid,unknown,collections', 'day' => 'nullable|date_format:Y-m-d', 'samples' => 'sometimes|boolean', 'export' => 'sometimes|boolean']);
        $sample = $request->boolean('samples');
        $demo = app()->environment('local') && config('business.local_market');
        abort_if($sample && ! $demo, 403);
        $today = now($tenant->timezone)->toDateString();
        $day = $data['day'] ?? $today;
        $view = $data['view'] ?? 'open';
        $term = $data['q'] ?? '';
        $base = Invoice::whereIsSample($sample);
        $totals = (clone $base)->whereNotNull('due_on')->selectRaw('coalesce(sum(balance_minor),0) as outstanding,coalesce(sum(case when due_on < ? then balance_minor else 0 end),0) as overdue', [$today])->first();
        $payments = InvoicePayment::whereReceivedOn($day)->whereHas('invoice', fn ($q) => $q->whereIsSample($sample));
        $methods = (clone $payments)->selectRaw('method,sum(amount_minor) as collected')->groupBy('method')->pluck('collected', 'method');
        $received = (clone $payments)->sum('amount_minor');
        $like = '%'.$term.'%';
        $match = fn ($q) => $q->where(fn ($s) => $s->where('customer', 'like', $like)->orWhere('customer_phone', 'like', $like)->orWhere('number', 'like', $like));
        $query = match ($view) {
            'collections' => $payments->with(['invoice', 'actor:id,name'])->when($term !== '', fn ($q) => $q->whereHas('invoice', $match))->latest('id'),
            'paid' => $base->whereBalanceMinor(0)->latest('id'),
            'unknown' => $base->whereNull('balance_minor')->latest('id'),
            default => $base->whereNotNull('due_on')->when($view === 'overdue', fn ($q) => $q->where('due_on', '<', $today))->orderBy('due_on')->orderBy('id')
        };
        if ($view !== 'collections' && $term !== '') {
            $match($query);
        }
        if ($request->boolean('export')) {
            Gate::authorize('manage', $tenant);

            return app(KhataExport::class)->download($query, $view, $sample);
        }
        $subtotal = $term !== '' && in_array($view, ['open', 'overdue', 'collections'], true) ? (clone $query)->reorder()->sum($view === 'collections' ? 'amount_minor' : 'balance_minor') : null;
        $rows = $query->paginate(15)->withQueryString()->fragment('ledger');

        return view('khata', compact('tenant', 'demo', 'sample', 'day', 'today', 'term', 'view', 'totals', 'methods', 'received', 'rows', 'subtotal'));
    }

    public function store(Request $request, TenantContext $context, CollectInvoice $service)
    {
        $service->record((int) $request->route('invoice'), $request->only('request_key', 'expected', 'mode', 'amount', 'method', 'due_on', 'received_on'));

        return redirect('/workspace/'.$context->id().'/invoices/'.$request->route('invoice'))->with('notice', 'Payment status saved.');
    }
}
