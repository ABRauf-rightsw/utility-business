<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\StockReceipt;
use App\Models\Tenant;
use App\Services\Inventory;
use App\Services\ReceiveStock;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InventoryController
{
    public function __construct(private TenantContext $context) {}

    private function tenant(string $ability = 'receiveStock'): Tenant
    {
        $tenant = $this->context->member()->tenant;
        Gate::authorize($ability, $tenant);

        return $tenant;
    }

    private function products(string $term)
    {
        return Product::when($term !== '', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%$term%")->orWhere('sku', 'like', "%$term%")));
    }

    public function index(Request $request)
    {
        $tenant = $this->tenant('viewProducts');
        $data = $request->validate(['q' => 'nullable|string|max:150', 'filter' => 'nullable|in:all,low,out,review,untracked,tracked']);
        $term = $data['q'] ?? '';
        $filter = $data['filter'] ?? 'all';
        $today = now($tenant->timezone)->toDateString();
        $end = now($tenant->timezone)->addDays(30)->toDateString();
        $dateField = ProductField::where('inventory_role', 'expiry')->where('archived', false)->first();
        $unitField = $filter === 'untracked' ? ProductField::where('inventory_role', 'unit')->where('archived', false)->first() : null;
        $base = $this->products($term);
        $sets = ['all' => $base, 'low' => (clone $base)->lowStock(), 'out' => (clone $base)->where('stock_milli', 0), 'untracked' => (clone $base)->whereNull('stock_milli'), 'tracked' => (clone $base)->whereNotNull('stock_milli')];
        if ($dateField) {
            $sets['review'] = (clone $base)->dateReview($end);
        }
        abort_unless(isset($sets[$filter]), 404);
        $counts = (clone $base)->inventoryCounts($dateField ? $end : null);
        $items = $sets[$filter]->when($filter === 'review', fn ($q) => $q->orderBy('review_on'))->orderBy('name')->orderBy('id')->paginate(20, total: $counts[$filter])->withQueryString();

        return view('inventory.index', compact('tenant', 'items', 'counts', 'filter', 'term', 'today', 'end', 'dateField', 'unitField'));
    }

    public function opening(Request $request)
    {
        $tenant = $this->tenant('updateProducts');
        $input = $request->validate([
            'counts' => 'required|array|max:20',
            'counts.*' => 'array:quantity,unit',
            'counts.*.quantity' => ['nullable', 'numeric', 'regex:/^\d{1,12}(\.\d{1,3})?$/'],
            'counts.*.unit' => 'nullable|string|max:100',
            'version' => 'required|integer',
        ]);
        $counts = array_filter($input['counts'], fn ($row) => isset($row['quantity']));
        if (! $counts || array_filter(array_keys($counts), fn ($key) => ! is_int($key) || $key < 1)) {
            throw ValidationException::withMessages(['counts' => 'Enter an opening count for at least one product.']);
        }
        DB::transaction(function () use ($tenant, $counts, $input) {
            $locked = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $this->context->resolve(auth()->id(), $locked->id);
            Gate::authorize('updateProducts', $locked);
            if ((int) $input['version'] !== (int) $locked->catalog_version) {
                throw ValidationException::withMessages(['version' => 'The catalog changed. Review units before saving again.']);
            }
            $items = Product::whereKey(array_keys($counts))->whereNull('stock_milli')->orderBy('id')->lockForUpdate()->get();
            if ($items->count() !== count($counts)) {
                throw ValidationException::withMessages(['counts' => 'A selected item is no longer untracked. Refresh and review the counts.']);
            }
            $fields = ProductField::where('archived', false)->get();
            $unit = $fields->firstWhere('inventory_role', 'unit');
            foreach ($items as $item) {
                $row = $counts[$item->id];
                $label = $row['unit'] ?? null;
                if (! $label || ($unit?->type === 'select' && ! in_array($label, $unit->choices, true))) {
                    throw ValidationException::withMessages(['counts' => 'Choose a valid selling unit for '.$item->name.'.']);
                }
                if ($unit) {
                    $item->attributes = array_replace($item->attributes ?? [], [$unit->key() => $label]);
                }
                Inventory::save($item, ['stock' => $row['quantity'], 'sale_unit' => $label], $fields);
            }
            $event = new Activity;
            $event->user_id = auth()->id();
            $event->action = 'Recorded opening stock for '.$items->count().' items';
            $event->save();
        }, 3);

        return redirect('/workspace/'.$tenant->id.'/inventory?filter=untracked')->with('notice', 'Opening counts saved for '.count($counts).' items.');
    }

    public function create(Request $request)
    {
        $tenant = $this->tenant();
        $data = $request->validate(['q' => 'nullable|string|max:150', 'item' => 'nullable|integer|min:1']);
        $products = $this->products($data['q'] ?? '')->whereNotNull('stock_milli')->orderBy('name')->orderBy('id')->simplePaginate(10);
        if ($request->expectsJson()) {
            return response()->json(['more' => $products->hasMorePages(), 'items' => $products->getCollection()->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'sku' => $item->sku, 'balance' => $item->balance(), 'unit' => $item->sale_unit])]);
        }
        $keys = collect((array) old('quantities', []))->keys()->filter(fn ($key) => is_int($key) && $key > 0)->take(50);
        if ($keys->isEmpty() && isset($data['item'])) {
            $keys->push((int) $data['item']);
        }
        $selected = Product::whereNotNull('stock_milli')->whereKey($keys->all())->get();
        if (isset($data['item']) && $selected->isEmpty()) {
            abort(404);
        }

        return view('inventory.create', compact('tenant', 'products', 'selected'));
    }

    public function store(Request $request, ReceiveStock $service)
    {
        $tenant = $this->tenant();
        $receipt = $service->post($request->only('request_key', 'supplier', 'reference', 'quantities'));

        return redirect('/workspace/'.$tenant->id.'/receipts/'.$receipt->id)->with('notice', 'Stock receipt recorded.');
    }

    public function receipts(Request $request)
    {
        $tenant = $this->tenant();
        $term = $request->validate(['q' => 'nullable|string|max:120'])['q'] ?? '';
        $receipts = StockReceipt::with('actor:id,name')->withCount('movements')->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('supplier', 'like', "%$term%")->orWhere('reference', 'like', "%$term%")->orWhereHas('movements', fn ($m) => $m->where(fn ($m) => $m->where('item_name', 'like', "%$term%")->orWhere('item_code', 'like', "%$term%")))))->latest('id')->paginate(15)->withQueryString();

        return view('inventory.receipts', compact('tenant', 'receipts', 'term'));
    }

    public function show(Request $request)
    {
        $tenant = $this->tenant();
        $receipt = StockReceipt::with(['actor:id,name', 'movements'])->findOrFail($request->route('receipt'));

        return view('inventory.show', compact('tenant', 'receipt'));
    }
}
