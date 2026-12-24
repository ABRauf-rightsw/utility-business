<?php

namespace App\Models;

use App\Services\Inventory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends BusinessModel
{
    use SoftDeletes;

    // One scoped scan supplies all tab counts, including the pagination total.
    public function scopeInventoryCounts($query, ?string $reviewThrough = null): array
    {
        $values = $query->selectRaw('COUNT(*) AS total_items, COUNT(stock_milli) AS tracked_items,
 COUNT(CASE WHEN stock_milli = 0 THEN 1 END) AS sold_out,
 COUNT(CASE WHEN stock_milli > 0 AND stock_milli <= reorder_milli THEN 1 END) AS low_items,
 COUNT(CASE WHEN review_on <= ? AND (stock_milli IS NULL OR stock_milli > 0) THEN 1 END) AS date_items', [$reviewThrough])->toBase()->first();
        $counts = ['all' => (int) $values->total_items, 'tracked' => (int) $values->tracked_items, 'untracked' => $values->total_items - $values->tracked_items, 'out' => (int) $values->sold_out, 'low' => (int) $values->low_items];
        if ($reviewThrough !== null) {
            $counts['review'] = (int) $values->date_items;
        }

        return $counts;
    }

    public function low(): bool
    {
        return $this->stock_milli !== null && $this->stock_milli > 0 && $this->reorder_milli !== null && $this->stock_milli <= $this->reorder_milli;
    }

    public function scopeLowStock($query)
    {
        return $query->where('stock_milli', '>', 0)->whereColumn('stock_milli', '<=', 'reorder_milli');
    }

    public function scopeDateReview($query, string $end)
    {
        return $query->where('review_on', '<=', $end)->where(fn ($q) => $q->whereNull('stock_milli')->orWhere('stock_milli', '>', 0));
    }

    public function balance(): string
    {
        return $this->stock_milli === null ? 'Untracked' : Inventory::display($this->stock_milli).' '.$this->sale_unit;
    }

    protected function casts(): array
    {
        return ['attributes' => 'array'];
    }

    public function image()
    {
        return $this->hasOne(Attachment::class, 'product_id')->where('kind', 'image')->where('active', true);
    }
}
