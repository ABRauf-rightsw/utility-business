<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IssueInvoice
{
    public function __construct(private TenantContext $context) {}

    public function issue(array $input, bool $sample = false, int $sampleNumber = 1, ?string $sampleDate = null): Invoice
    {
        if ($sample) {
            abort_unless(app()->runningInConsole() && app()->environment(['local', 'testing']), 403);
        }
        $data = Validator::make($input, [
            'request_key' => 'required|uuid', 'customer' => 'required|string|max:150', 'customer_phone' => 'nullable|string|max:32',
            'items' => 'required|array|list|min:1|max:50',
            'items.*' => 'required|array:product_id,description,quantity,price',
            'items.*.product_id' => 'nullable|integer|min:1',
            'items.*.description' => 'nullable|string|max:150',
            'items.*.quantity' => ['required', 'numeric', 'min:0.001', 'max:100000', 'regex:/^\d{1,6}(\.\d{1,3})?$/'],
            'items.*.price' => ['required', 'regex:/^[0-9]{1,9}(\.[0-9]{1,2})?$/'],
        ])->validate();

        return DB::transaction(function () use ($data, $sample, $sampleNumber, $sampleDate, $input) {
            $tenant = Tenant::lockForUpdate()->findOrFail($this->context->id());
            $this->context->resolve(auth()->id(), $tenant->id);
            Gate::authorize('issueInvoices', $tenant);
            $existing = Invoice::where('request_key', $data['request_key'])->first();
            if ($existing) {
                return $existing;
            }
            $products = Product::whereIn('id', array_filter(array_column($data['items'], 'product_id')))->lockForUpdate()->get()->keyBy('id');
            $sales = [];
            $priceKey = ProductField::ordered()->where('archived', false)->where('type', 'money')->first()?->key();
            $lines = [];
            $total = 0;
            foreach ($data['items'] as $i => $item) {
                $id = $item['product_id'] ?? null;
                $product = $id ? $products->get($id) : null;
                if ($id && ! $product) {
                    throw ValidationException::withMessages(["items.$i.product_id" => 'Select an item from this business.']);
                }
                $description = $product?->name ?? trim($item['description'] ?? '');
                if ($description === '') {
                    throw ValidationException::withMessages(["items.$i.description" => 'Choose a product or describe the item.']);
                }
                if (! $product && ! $sample) {
                    $matches = Product::where(fn ($q) => $q->whereRaw('lower(name) = lower(?)', [$description])->orWhereRaw('lower(sku) = lower(?)', [$description]))->lockForUpdate()->limit(2)->get();
                    if ($matches->count() > 1) {
                        throw ValidationException::withMessages(["items.$i.description" => 'Several products match. Choose a specific code in the list.']);
                    }
                    $product = $matches->first();
                    if (! $product) {
                        if (Gate::denies('createProducts', $tenant)) {
                            throw ValidationException::withMessages(["items.$i.description" => 'Choose an existing product. Adding products requires permission.']);
                        }
                        $product = new Product;
                        $product->name = $description;
                        $product->sku = 'CUSTOM-'.Str::ulid();
                        $product->source = 'invoice';
                        $product->sale_unit = 'unit';
                        $product->attributes = $priceKey ? [$priceKey => (string) $item['price']] : [];
                        $product->catalog_version = $tenant->catalog_version;
                        $product->save();
                    }
                    $description = $product->name;
                }
                $qty = Inventory::milli($item['quantity']);
                if (! $sample) {
                    $sales[$product->id] ??= [$product, 0, $i];
                    $sales[$product->id][1] += $qty;
                }
                [$whole,$fraction] = array_pad(explode('.', (string) $item['price']), 2, '');
                $line = new InvoiceItem;
                $line->product_id = $product?->id;
                $line->sku = $product?->sku;
                $line->description = $description;
                $line->quantity = Inventory::display($qty);
                $line->sale_unit = $product?->sale_unit ?? 'unit';
                $line->unit_price_minor = (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
                $line->total_minor = intdiv($qty, 1000) * $line->unit_price_minor + intdiv(($qty % 1000) * $line->unit_price_minor + 500, 1000);
                $total += $line->total_minor;
                $lines[] = $line;
            }
            if (! $sample) {
                $tenant->invoice_sequence++;
                $tenant->save();
            }
            $invoice = new Invoice;
            $invoice->number = $sample ? 'SAMPLE-'.str_pad((string) $sampleNumber, 3, '0', STR_PAD_LEFT) : 'INV-'.str_pad((string) $tenant->invoice_sequence, 6, '0', STR_PAD_LEFT);
            $invoice->request_key = $data['request_key'];
            $invoice->user_id = auth()->id();
            $invoice->is_sample = $sample;
            $invoice->customer = $data['customer'];
            $invoice->customer_phone = $data['customer_phone'] ?? null;
            $invoice->issued_on = ($sample && $sampleDate) ? $sampleDate : now($tenant->timezone)->toDateString();
            $invoice->business_name = $tenant->name;
            $invoice->business_city = $tenant->city;
            $invoice->business_phone = $tenant->phone;
            $invoice->business_email = $tenant->contact_email;
            $invoice->business_address = $tenant->address;
            $invoice->footer = $tenant->invoice_footer;
            $invoice->logo_attachment_id = $tenant->logo?->id;
            $invoice->currency = $tenant->currency;
            $invoice->total_minor = $total;
            $invoice->save();
            $invoice->items()->saveMany($lines);
            if (! $sample) {
                Inventory::sell($invoice, $sales);
            }
            $event = new Activity;
            $event->user_id = auth()->id();
            $event->action = 'Issued invoice '.$invoice->number;
            $event->save();

            if (($input['mode'] ?? 'later') !== 'later') {
                app(CollectInvoice::class)->record($invoice->id, ['expected' => 'unknown'] + $input);
                $invoice->refresh();
            }

            return $invoice;
        }, 3);
    }
}
