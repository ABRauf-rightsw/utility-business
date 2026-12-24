<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ProductField;
use App\Models\Tenant;
use App\Services\CatalogSchema;
use App\Services\Inventory;
use App\Services\InventoryFields;
use App\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogSettingsController
{
    public function __construct(private TenantContext $context, private CatalogSchema $schema) {}

    private function change(callable $action)
    {
        DB::transaction(function () use ($action) {
            $tenant = Tenant::lockForUpdate()->findOrFail($this->context->id());
            Gate::authorize('manage', $tenant);
            $this->schema->checkVersion($tenant);
            $message = $action($tenant);
            $this->schema->snapshot($tenant);
            $event = new Activity;
            $event->user_id = auth()->id();
            $event->action = $message;
            $event->save();
        });

        if (request()->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return redirect('/workspace/'.$this->context->id().'/catalog#fields')->with('notice', 'Catalog updated.');
    }

    public function settings(Request $request)
    {
        return $this->change(function (Tenant $tenant) use ($request) {
            $data = $request->validate(['title' => 'required|string|max:60', 'name' => 'required|string|max:60', 'sku' => 'required|string|max:60|different:name']);
            $tenant->catalog = $data + ['photo' => $request->boolean('photo'), 'manual_code' => $request->boolean('manual_code')];

            return 'Updated catalog layout';
        });
    }

    public function field(Request $request)
    {
        return $this->change(function (Tenant $tenant) use ($request) {
            $field = $request->route('field') ? ProductField::findOrFail($request->route('field')) : new ProductField;
            $action = $request->input('action', $field->exists ? 'toggle' : 'create');
            if ($field->exists && $action === 'toggle') {
                $field->visible = ! $field->visible;
            } elseif ($field->exists && in_array($action, ['archive', 'restore'], true)) {
                $field->archived = $action === 'archive';
            } else {
                $unique = Rule::unique('product_fields')->where('tenant_id', $tenant->id);
                if ($field->exists) {
                    $unique->ignore($field);
                }
                $data = $request->validate(['label' => ['required', 'string', 'max:60', $unique],
                    'type' => ['required', Rule::in($field->exists ? [$field->type] : array_keys(ProductField::TYPES))],
                    'position' => 'nullable|integer|min:0|max:65535', 'choices' => 'nullable|string|max:2500']);
                $role = InventoryFields::role($data['label'], $data['type']);
                if (! $role && in_array(strtolower(trim($data['label'])), Inventory::STOCK, true)) {
                    throw ValidationException::withMessages(['type' => 'Use Decimal for stock.']);
                }
                if ($role && $field->exists && $field->inventory_role !== $role) {
                    throw ValidationException::withMessages(['label' => 'Create a new inventory field instead of changing the meaning of existing data.']);
                }
                if (! $field->exists) {
                    if ($role && ProductField::where('inventory_role', $role)->exists()) {
                        throw ValidationException::withMessages(['label' => 'A field already tracks this inventory value. Edit or restore that field.']);
                    }
                    $field->inventory_role = $role;
                }
                $field->label = $data['label'];
                $field->type = $data['type'];
                $field->required = $request->boolean('required');
                $field->position = $data['position'] ?? $field->position ?? 100;
                if (! $field->exists) {
                    $field->visible = true;
                }
                if ($field->type === 'select') {
                    $options = collect(explode(',', $data['choices'] ?? ''))->map(fn ($s) => trim($s))->filter(fn ($s) => $s !== '')->uniqueStrict()->values();
                    if ($options->isEmpty() || $options->count() > 50 || $options->contains(fn ($s) => mb_strlen($s) > 100)) {
                        throw ValidationException::withMessages(['choices' => 'Provide 1 to 50 comma-separated choices, each up to 100 characters.']);
                    }
                    $field->choices = $options->all();
                }
            }
            $field->save();
            if (ProductField::where('archived', false)->count() > 50) {
                throw ValidationException::withMessages(['label' => 'Archive a field first. Limit is 50 active fields.']);
            }

            return 'Updated catalog field '.$field->label;
        });
    }
}
