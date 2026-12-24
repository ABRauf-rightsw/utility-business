<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use Illuminate\Validation\ValidationException;

class Inventory
{
    public const STOCK = ['stock', 'stock quantity', 'available stock', 'stock on hand', 'current stock', 'in stock'];

    public const UNIT = ['sale unit', 'selling unit', 'unit'];

    public static function milli(string $value): int
    {
        [$whole,$part] = array_pad(explode('.', $value), 2, '');

        return (int) $whole * 1000 + (int) str_pad($part, 3, '0');
    }

    public static function display(int $milli): string
    {
        return ($milli < 0 ? '-' : '').intdiv(abs($milli), 1000).rtrim(rtrim('.'.str_pad((string) (abs($milli) % 1000), 3, '0', STR_PAD_LEFT), '0'), '.');
    }

    // Called inside the same tenant lock as the product or invoice write.
    public static function record(Product $product, int $delta, string $reason, ?Invoice $invoice = null, ?StockReceipt $receipt = null): void
    {
        $entry = new StockMovement;
        $entry->user_id = auth()->id();
        $entry->item_name = $product->name;
        $entry->item_code = $product->sku;
        $entry->product_id = $product->id;
        $entry->receipt_id = $receipt?->id;
        $entry->invoice_id = $invoice?->id;
        $entry->reason = $reason;
        $entry->delta_milli = $delta;
        $entry->balance_milli = $product->stock_milli;
        $entry->sale_unit = $product->sale_unit;
        $entry->save();
    }

    public static function save(Product $product, array $data, $fields): void
    {
        $stock = $fields->firstWhere('inventory_role', 'stock');
        $unit = $fields->firstWhere('inventory_role', 'unit');
        $count = $data['stock'] ?? ($stock ? ($data['fields'][$stock->key()] ?? null) : null);
        $label = $data['sale_unit'] ?? ($unit ? ($data['fields'][$unit->key()] ?? null) : null);
        $previous = $product->stock_milli;
        if ($label !== null && mb_strlen($label) > 100) {
            throw ValidationException::withMessages(['sale_unit' => 'Use a shorter selling unit.']);
        }
        if ($previous !== null && $label !== null && $label !== $product->sale_unit) {
            throw ValidationException::withMessages(['sale_unit' => 'A tracked item keeps its unit. Create a separate item for a different unit.']);
        }
        $product->sale_unit = $label ?? $product->sale_unit ?? 'unit';
        if ($count !== null) {
            if (! preg_match('/^\d{1,12}(\.\d{1,3})?$/', (string) $count)) {
                throw ValidationException::withMessages(['stock' => 'Enter a non-negative stock count with up to three decimal places.']);
            }
            $next = self::milli($count);
            if ($product->exists && $next !== $previous && (string) ($data['balance'] ?? '') !== (string) $previous) {
                throw ValidationException::withMessages(['stock' => 'Stock changed during editing. Reopen this item before adjusting its balance.']);
            }
            $product->stock_milli = $next;
        }
        $minimum = $fields->firstWhere('inventory_role', 'minimum');
        $expiry = $fields->firstWhere('inventory_role', 'expiry');
        if ($expiry && array_key_exists($expiry->key(), $data['fields'] ?? [])) {
            $product->review_on = $data['fields'][$expiry->key()];
        }
        if (($minimum && array_key_exists($minimum->key(), $data['fields'] ?? [])) || (! $minimum && array_key_exists('reorder', $data))) {
            $threshold = $minimum ? $data['fields'][$minimum->key()] : $data['reorder'];
            if ($threshold !== null && ! preg_match('/^\d{1,12}(\.\d{1,3})?$/', (string) $threshold)) {
                throw ValidationException::withMessages(['reorder' => 'Enter a non-negative reorder level with up to three decimal places.']);
            }
            $product->reorder_milli = $threshold === null ? null : self::milli($threshold);
        }
        self::sync($product, $stock);
        $product->save();
        if ($product->stock_milli !== $previous) {
            self::record($product, $product->stock_milli - ($previous ?? 0), $previous === null ? 'opening' : 'adjustment');
        }
    }

    public static function sync(Product $product, ?ProductField $field): void
    {
        if ($field && $product->stock_milli !== null) {
            $product->attributes = array_replace($product->attributes ?? [], [$field->key() => self::display($product->stock_milli)]);
        }
    }

    public static function sell(Invoice $invoice, array $sales): void
    {
        $field = ProductField::where('inventory_role', 'stock')->first();
        foreach ($sales as [$product,$qty,$index]) {
            if ($product->stock_milli === null) {
                continue;
            }
            if ($product->stock_milli < $qty) {
                throw ValidationException::withMessages(["items.$index.quantity" => $product->name.' has only '.self::display($product->stock_milli).' '.$product->sale_unit.' available.']);
            }
            $product->stock_milli -= $qty;
            self::sync($product, $field);
            $product->save();
            self::record($product, -$qty, 'sale', $invoice);
        }
    }
}
