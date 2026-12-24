<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\Request;

class SalesReport
{
    public function __construct(private Tenant $tenant, private string $term, private string $period) {}

    public static function filters(Request $request, Tenant $tenant, string $default = 'all'): self
    {
        $data = $request->validate(['q' => 'nullable|string|max:150', 'period' => 'nullable|in:all,today,week,month']);

        return new self($tenant, $data['q'] ?? '', $data['period'] ?? $default);
    }

    private function dated()
    {
        $date = now($this->tenant->timezone);
        $start = match ($this->period) {
            'week' => $date->copy()->startOfWeek(1),'month' => $date->copy()->startOfMonth(),'today' => $date,default => null
        };

        return Invoice::when($start, fn ($q) => $q->whereBetween('issued_on', [$start->toDateString(), $date->toDateString()]));
    }

    private function matchingLines()
    {
        $like = '%'.$this->term.'%';

        return InvoiceItem::when($this->term !== '', fn ($query) => $query->where(fn ($q) => $q->where('description', 'like', $like)->orWhere('sku', 'like', $like)->orWhereIn('product_id', Product::withTrashed()->select('id')->where(fn ($p) => $p->where('name', 'like', $like)->orWhere('sku', 'like', $like)))));
    }

    public function invoices()
    {
        $like = '%'.$this->term.'%';

        return $this->dated()->when($this->term !== '', fn ($q) => $q->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('customer', 'like', $like)->orWhere('customer_phone', 'like', $like)->orWhereIn('id', $this->matchingLines()->select('invoice_id'))))->latest('id')->paginate(20)->withQueryString();
    }

    public function dashboard(bool $overview = false): array
    {
        $lines = $this->matchingLines()->whereIn('invoice_id', $this->dated()->where('is_sample', false)->select('id'));
        $totals = (clone $lines)->selectRaw('COUNT(DISTINCT invoice_id) as bills, COALESCE(SUM(total_minor),0) as revenue')->first();
        $sales = $lines->selectRaw('product_id, sale_unit, MAX(description) as label, COUNT(DISTINCT invoice_id) as bills, SUM(round(quantity*1000)) as sold, SUM(total_minor) as revenue')->with('product')->groupBy('product_id', 'sale_unit')->orderByDesc('revenue')->orderBy('product_id')->orderBy('sale_unit')->paginate(10, ['*'], 'sales', $overview ? 1 : null)->withQueryString()->fragment('sales');

        return compact('totals', 'sales') + Product::query()->inventoryCounts();
    }
}
