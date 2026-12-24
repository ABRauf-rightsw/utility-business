<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->softDeletes();
            $t->unsignedBigInteger('stock_milli')->nullable();
            $t->string('sale_unit', 100)->default('unit');
            $t->string('source', 20)->default('catalog');
            $t->index(['tenant_id', 'deleted_at', 'name']);
        });
        Schema::table('invoice_items', function (Blueprint $t) {
            $t->string('sale_unit', 100)->default('unit');
            $t->decimal('quantity', 13, 3)->change();
        });
        Schema::table('invoices', fn (Blueprint $t) => $t->index(['tenant_id', 'issued_on']));
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->unsignedBigInteger('product_id');
            $t->unsignedBigInteger('invoice_id')->nullable();
            $t->bigInteger('delta_milli');
            $t->unsignedBigInteger('balance_milli');
            $t->string('sale_unit', 100);
            $t->string('reason', 24);
            $t->timestamps();
            $t->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
            $t->foreign(['tenant_id', 'invoice_id'])->references(['tenant_id', 'id'])->on('invoices');
            $t->unique(['tenant_id', 'invoice_id', 'product_id']);
        });
        // Preserve current counts as opening balances. Past invoices may already be reflected.
        $fields = DB::table('product_fields')->where('archived', false)->orderBy('position')->orderBy('id')->get()->groupBy('tenant_id');
        DB::transaction(function () use ($fields) {
            foreach (DB::table('products')->lazyById() as $row) {
                $data = json_decode($row->attributes ?? '{}', true);
                $stock = null;
                $unit = null;
                foreach ($fields->get($row->tenant_id, []) as $field) {
                    $value = $data['f'.$field->id] ?? null;
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $label = strtolower(trim($field->label));
                    if (in_array($label, ['sale unit', 'selling unit', 'unit']) && mb_strlen($value) <= 100) {
                        $unit ??= $value;
                    }
                    if (in_array($label, ['stock', 'stock quantity', 'available stock', 'stock on hand', 'current stock', 'in stock']) && preg_match('/^\d{1,12}(\.\d{1,3})?$/', (string) $value)) {
                        [$whole,$part] = array_pad(explode('.', (string) $value), 2, '');
                        $stock ??= (int) $whole * 1000 + (int) str_pad($part, 3, '0');
                    }
                }
                if ($stock === null && ! $unit) {
                    continue;
                }
                DB::table('products')->where('id', $row->id)->where('tenant_id', $row->tenant_id)->update(['stock_milli' => $stock, 'sale_unit' => $unit ?: 'unit']);
                if ($stock !== null) {
                    DB::table('stock_movements')->insert(['tenant_id' => $row->tenant_id, 'product_id' => $row->id, 'reason' => 'opening', 'delta_milli' => $stock, 'balance_milli' => $stock, 'sale_unit' => $unit ?: 'unit', 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        if (DB::table('stock_movements')->exists() || DB::table('products')->whereNotNull('deleted_at')->exists() || DB::table('invoice_items')->whereRaw('quantity <> floor(quantity)')->exists()) {
            throw new RuntimeException('Inventory history exists. Restore a backup instead.');
        }
        Schema::drop('stock_movements');
        Schema::table('invoices', fn (Blueprint $t) => $t->dropIndex(['tenant_id', 'issued_on']));
        Schema::table('invoice_items', function (Blueprint $t) {
            $t->dropColumn('sale_unit');
            $t->unsignedInteger('quantity')->change();
        });
        Schema::table('products', function (Blueprint $t) {
            $t->dropIndex(['tenant_id', 'deleted_at', 'name']);
            $t->dropColumn(['stock_milli', 'sale_unit', 'source', 'deleted_at']);
        });
    }
};
