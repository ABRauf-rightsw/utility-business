<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\Tenant;
use App\Services\CompressedImages;
use App\Services\IssueInvoice;
use App\Services\SalesReport;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class InvoiceController
{
    public function __construct(private TenantContext $context) {}

    private function tenant(string $ability = 'viewInvoices'): Tenant
    {
        $tenant = $this->context->member()->tenant;
        Gate::authorize($ability, $tenant);

        return $tenant;
    }

    public function index()
    {
        $tenant = $this->tenant();
        $invoices = SalesReport::filters(request(), $tenant)->invoices();

        return view('invoices.index', compact('tenant', 'invoices'));
    }

    public function create(Request $request)
    {
        $tenant = $this->tenant('issueInvoices');
        $q = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $price = ProductField::ordered()->where('archived', false)->where('type', 'money')->first()?->key();
        $products = Product::when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', '%'.$q.'%')->orWhere('sku', 'like', '%'.$q.'%')))->orderBy('name')->orderBy('id')->simplePaginate(12);
        if ($request->expectsJson()) {
            return response()->json(['more' => $products->hasMorePages(), 'results' => $products->getCollection()->map(fn ($product) => ['id' => $product->id, 'name' => $product->name, 'sku' => $product->sku, 'balance' => $product->balance(), 'unit' => $product->sale_unit, 'price' => $price ? ($product->attributes[$price] ?? '') : ''])]);
        }

        return view('invoices.create', compact('tenant', 'products', 'price'));
    }

    public function store(Request $request, IssueInvoice $service)
    {
        $tenant = $this->tenant('issueInvoices');
        $invoice = $service->issue($request->only(['request_key', 'customer', 'customer_phone', 'items', 'mode', 'amount', 'method', 'due_on']));

        return redirect('/workspace/'.$tenant->id.'/invoices/'.$invoice->id);
    }

    public function show(Request $request)
    {
        $tenant = $this->tenant();
        $invoice = Invoice::with('items')->findOrFail($request->route('invoice'));

        $payments = $invoice->payments()->with('actor:id,name')->latest('id')->paginate(10)->fragment('payments');

        return view('invoices.show', compact('tenant', 'invoice', 'payments'));
    }

    public function logo(Request $request, CompressedImages $images)
    {
        $this->tenant();

        return $images->serve(Invoice::findOrFail($request->route('invoice'))->logo);
    }
}
