<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Services\CatalogSchema;
use App\Services\CompressedImages;
use App\Services\Inventory;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CatalogController
{
    public function __construct(private TenantContext $context) {}

    private function tenant(string $ability = 'viewProducts'): Tenant
    {
        $tenant = $this->context->member()->tenant;
        Gate::authorize($ability, $tenant);

        return $tenant;
    }

    private function log(string $action): void
    {
        $event = new Activity;
        $event->user_id = auth()->id();
        $event->action = $action;
        $event->save();
    }

    public function index(Request $request)
    {
        $tenant = $this->tenant($request->route('product') !== null ? 'updateProducts' : 'viewProducts');
        $editing = $request->route('product') !== null ? Product::findOrFail($request->route('product')) : null;
        $settings = CatalogSchema::settings($tenant);
        $all = ProductField::ordered()->get();
        $fields = $all->where('archived', false);
        $stock = $fields->firstWhere('inventory_role', 'stock');
        $unit = $fields->firstWhere('inventory_role', 'unit');
        $minimum = $fields->firstWhere('inventory_role', 'minimum');
        $search = $request->validate(['q' => 'nullable|string|max:150'])['q'] ?? '';
        $products = Product::with('image')->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('sku', 'like', "%$search%")))->latest('id')->paginate(15)->withPath('/workspace/'.$tenant->id.'/catalog')->withQueryString();

        return view('catalog', compact('tenant', 'editing', 'settings', 'fields', 'all', 'products', 'stock', 'unit', 'search', 'minimum'));
    }

    public function store(Request $request, CompressedImages $images, CatalogSchema $schema)
    {
        $tenant = $this->tenant($request->route('product') !== null ? 'updateProducts' : 'createProducts');
        $request->validate(['image' => CompressedImages::RULE]);
        $images->replace($request->file('image'), 'image', function () use ($tenant, $request, $schema) {
            return DB::transaction(function () use ($tenant, $request, $schema) {
                $locked = Tenant::lockForUpdate()->findOrFail($tenant->id);
                $this->context->resolve(auth()->id(), $locked->id);
                Gate::authorize($request->route('product') !== null ? 'updateProducts' : 'createProducts', $locked);
                $schema->checkVersion($locked);
                $settings = CatalogSchema::settings($locked);
                $product = $request->route('product') !== null ? Product::lockForUpdate()->findOrFail($request->route('product')) : new Product;
                $fields = ProductField::ordered()->where('archived', false)->get();
                $unique = Rule::unique('products')->where('tenant_id', $tenant->id);
                if ($product->exists) {
                    $unique->ignore($product);
                }
                $rules = ['reorder' => 'nullable|numeric', 'balance' => 'nullable|integer|min:0', 'stock' => ['nullable', 'numeric'], 'sale_unit' => 'nullable|string|max:100', 'name' => 'required|string|max:150', 'sku' => $settings['manual_code'] ? ['required', 'string', 'max:64', $unique] : ['prohibited'],
                    'image' => $settings['photo'] ? CompressedImages::RULE : 'prohibited',
                    'fields' => $fields->isEmpty() ? ['prohibited'] : ['sometimes', 'array:'.$fields->map->key()->implode(',')]];
                foreach ($fields as $field) {
                    $rules['fields.'.$field->key()] = $field->id === $fields->firstWhere('inventory_role', 'stock')?->id ? [$field->required ? 'required' : 'nullable', 'numeric'] : $field->rules();
                }
                $valid = $request->validate($rules, [], $fields->mapWithKeys(fn ($f) => ['fields.'.$f->key() => $f->label])->all() + ['name' => $settings['name'], 'sku' => $settings['sku']]);
                $product->name = $valid['name'];
                $product->sku = $settings['manual_code'] ? $valid['sku'] : ($product->sku ?? (string) Str::ulid());
                $product->attributes = array_replace($product->attributes ?? [], $valid['fields'] ?? []);
                $product->catalog_version = $locked->catalog_version;
                $action = $product->exists ? 'Edited' : 'Added';
                Inventory::save($product, $valid, $fields);
                $this->log($action.' product '.$product->name);

                return $product;
            });
        });

        return redirect($this->listUrl($request, $tenant))->with('notice', 'Item saved.');
    }

    private function listUrl(Request $request, Tenant $tenant): string
    {
        $query = http_build_query(array_filter(['q' => is_string($request->query('q')) ? $request->query('q') : null, 'page' => $request->integer('page') > 1 ? $request->integer('page') : null], fn ($v) => $v !== null));

        return '/workspace/'.$tenant->id.'/catalog'.($query ? '?'.$query : '');
    }

    public function destroy(Request $request)
    {
        $tenant = $this->tenant('deleteProducts');
        DB::transaction(function () use ($tenant, $request) {
            $locked = Tenant::lockForUpdate()->findOrFail($tenant->id);
            $this->context->resolve(auth()->id(), $locked->id);
            Gate::authorize('deleteProducts', $locked);
            $product = Product::lockForUpdate()->findOrFail($request->route('product'));
            $product->delete();
            $this->log('Deleted product '.$product->name);
        });

        return redirect($this->listUrl($request, $tenant))->with('notice', 'Product removed. Invoice history retained.');
    }

    public function history(Request $request)
    {
        $tenant = $this->tenant();
        $product = Product::withTrashed()->findOrFail($request->route('product'));
        $entries = StockMovement::with(['invoice', 'actor:id,name', 'receipt'])->whereProductId($product->id)->latest('id')->paginate(15);

        return view('stock', compact('tenant', 'product', 'entries'));
    }

    public function image(Request $request, CompressedImages $images)
    {
        $this->tenant();

        return $images->serve(Product::findOrFail($request->route('product'))->image);
    }

    public function logo(CompressedImages $images)
    {
        return $images->serve($this->context->member()->tenant->logo);
    }
}
