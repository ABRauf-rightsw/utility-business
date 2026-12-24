<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CatalogSchema
{
    public const DEFAULTS = ['title' => 'Products', 'name' => 'Product name', 'sku' => 'SKU', 'manual_code' => true, 'photo' => true];

    public static function settings(Tenant $tenant): array
    {
        return ($tenant->catalog ?? []) + self::DEFAULTS;
    }

    // Approval already holds the tenant lock. Provision only once, even on reactivation.
    public function provision(Tenant $tenant): void
    {
        if ($tenant->catalog_version > 0) {
            return;
        }
        $preset = config('business.templates')[$tenant->industry] ?? null;
        if (! $preset) {
            return;
        }
        $tenant->catalog = $preset['settings'];
        foreach ($preset['fields'] as $i => $field) {
            DB::table('product_fields')->insert([
                'inventory_role' => InventoryFields::role($field['label'], $field['type']),
                'tenant_id' => $tenant->id, 'label' => $field['label'], 'type' => $field['type'], 'position' => ($i + 1) * 10,
                'choices' => isset($field['choices']) ? json_encode($field['choices'], JSON_THROW_ON_ERROR) : null,
                'required' => $field['required'] ?? false, 'visible' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $this->snapshot($tenant);
    }

    public function snapshot(Tenant $tenant): void
    {
        $fields = DB::table('product_fields')->where('tenant_id', $tenant->id)->orderBy('position')->orderBy('id')->get(['id', 'label', 'type', 'position', 'required', 'visible', 'archived', 'choices', 'inventory_role']);
        foreach ($fields as $field) {
            if ($field->choices) {
                $field->choices = json_decode($field->choices, true, flags: JSON_THROW_ON_ERROR);
            }
        }
        $tenant->catalog_version++;
        $tenant->save();
        DB::table('catalog_versions')->insert(['tenant_id' => $tenant->id, 'version' => $tenant->catalog_version, 'definition' => json_encode(['settings' => self::settings($tenant), 'fields' => $fields], JSON_THROW_ON_ERROR), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function checkVersion(Tenant $tenant): void
    {
        if (request()->has('version') && (string) request('version') !== (string) $tenant->catalog_version) {
            throw ValidationException::withMessages(['version' => 'The catalog changed. Reload this page before saving.']);
        }
    }
}
