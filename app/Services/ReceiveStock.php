<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\StockReceipt;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReceiveStock
{
    public function __construct(private TenantContext $context) {}

    public function post(array $input): StockReceipt
    {
        $data = Validator::make($input, [
            'request_key' => 'required|uuid', 'supplier' => 'nullable|string|max:120|required_with:reference', 'reference' => 'nullable|string|max:80',
            'quantities' => 'required|array|min:1|max:50',
            'quantities.*' => ['required', 'numeric', 'min:0.001', 'regex:/^\d{1,12}(\.\d{1,3})?$/'],
        ], ['quantities.required' => 'Add a tracked product to this receipt.', 'quantities.*.regex' => 'Use up to three decimal places for each delivery quantity.'])->validate();
        $amounts = [];
        foreach ($data['quantities'] as $id => $quantity) {
            if (! is_int($id) || $id < 1) {
                throw ValidationException::withMessages(['quantities' => 'Invalid product selection.']);
            }
            $amounts[$id] = Inventory::milli($quantity);
        }
        ksort($amounts);
        $supplier = $data['supplier'] ?? null;
        $reference = $data['reference'] ?? null;
        $fingerprint = hash('sha256', json_encode([$supplier, $reference, $amounts], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $supplier, $reference, $amounts, $fingerprint) {
            $tenant = Tenant::lockForUpdate()->findOrFail($this->context->id());
            $this->context->resolve(auth()->id(), $tenant->id);
            Gate::authorize('receiveStock', $tenant);
            $prior = StockReceipt::where('request_key', $data['request_key'])->first();
            if ($prior) {
                if ($prior->fingerprint !== $fingerprint) {
                    throw ValidationException::withMessages(['request_key' => 'This receipt was already saved. Start a new receipt.']);
                }

                return $prior;
            }
            if ($reference !== null && StockReceipt::whereRaw('lower(supplier)=lower(?) and lower(reference)=lower(?)', [$supplier, $reference])->exists()) {
                throw ValidationException::withMessages(['reference' => 'This supplier reference is already in receipt history.']);
            }
            $products = Product::whereKey(array_keys($amounts))->whereNotNull('stock_milli')->orderBy('id')->lockForUpdate()->get();
            if ($products->count() !== count($amounts)) {
                throw ValidationException::withMessages(['quantities' => 'Select only active, tracked products from this workspace.']);
            }
            $receipt = new StockReceipt;
            $receipt->user_id = auth()->id();
            $receipt->request_key = $data['request_key'];
            $receipt->fingerprint = $fingerprint;
            $receipt->supplier = $supplier;
            $receipt->reference = $reference;
            $receipt->save();
            $stock = ProductField::where('inventory_role', 'stock')->first();
            foreach ($products as $item) {
                $delta = $amounts[$item->id];
                if ($item->stock_milli + $delta > 999999999999999) {
                    throw ValidationException::withMessages(['quantities' => 'The resulting count is too large for '.$item->name.'.']);
                }
                $item->stock_milli += $delta;
                Inventory::sync($item, $stock);
                $item->save();
                Inventory::record($item, $delta, 'delivery', receipt: $receipt);
            }
            $activity = new Activity;
            $activity->user_id = auth()->id();
            $activity->action = 'Received delivery '.$receipt->number().' · '.$products->count().' product(s)';
            $activity->save();

            return $receipt;
        }, 3);
    }
}
