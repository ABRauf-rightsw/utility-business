<?php

use App\Services\InventoryFields;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_fields', function (Blueprint $t) {
            $t->string('inventory_role', 16)->nullable();
            $t->unique(['tenant_id', 'inventory_role']);
        });
        Schema::table('products', function (Blueprint $t) {
            $t->unsignedBigInteger('reorder_milli')->nullable();
            $t->date('review_on')->nullable();
            $t->index(['tenant_id', 'deleted_at', 'review_on'], 'product_review_idx');
            $t->index(['tenant_id', 'deleted_at', 'stock_milli'], 'product_balance_idx');
        });
        Schema::create('stock_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->uuid('request_key');
            $t->char('fingerprint', 64);
            $t->string('supplier', 120)->nullable();
            $t->string('reference', 80)->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'request_key']);
            $t->unique(['tenant_id', 'supplier', 'reference'], 'supplier_delivery_reference');
        });
        Schema::table('stock_movements', function (Blueprint $t) {
            $t->unsignedBigInteger('receipt_id')->nullable();
            $t->string('item_name', 150)->nullable();
            $t->string('item_code', 64)->nullable();
            $t->unique(['tenant_id', 'receipt_id', 'product_id'], 'receipt_product_once');
            $t->foreign(['tenant_id', 'receipt_id'], 'movement_receipt_fk')->references(['tenant_id', 'id'])->on('stock_receipts');
            $t->index(['tenant_id', 'product_id', 'id'], 'item_history_idx');
        });
        DB::transaction(function () {
            $bindings = [];
            foreach (DB::table('product_fields')->where('archived', false)->orderBy('position')->orderBy('id')->get() as $field) {
                $role = InventoryFields::role($field->label, $field->type);
                if (! $role || isset($bindings[$field->tenant_id][$role])) {
                    continue;
                }
                $bindings[$field->tenant_id][$role] = 'f'.$field->id;
                DB::table('product_fields')->where('tenant_id', $field->tenant_id)->where('id', $field->id)->update(['inventory_role' => $role]);
            }
            foreach (DB::table('products')->select(['id', 'tenant_id', 'attributes'])->lazyById() as $item) {
                $map = $bindings[$item->tenant_id] ?? [];
                $values = json_decode($item->attributes ?? '{}', true, flags: JSON_THROW_ON_ERROR);
                $minimum = $values[$map['minimum'] ?? ''] ?? null;
                $date = $values[$map['expiry'] ?? ''] ?? null;
                $changes = [];
                if (is_scalar($minimum) && preg_match('/^\d{1,12}(\.\d{1,3})?$/', (string) $minimum)) {
                    [$whole,$part] = array_pad(explode('.', (string) $minimum), 2, '');
                    $changes['reorder_milli'] = (int) $whole * 1000 + (int) str_pad($part, 3, '0');
                }
                if (is_string($date) && preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/', $date, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                    $changes['review_on'] = $date;
                }
                if ($changes) {
                    DB::table('products')->where('tenant_id', $item->tenant_id)->where('id', $item->id)->update($changes);
                }
            }
        });
    }

    public function down(): void
    {
        if (DB::table('stock_receipts')->exists()) {
            throw new RuntimeException('Stock receipts exist. Use a backup to preserve receiving history.');
        }
        Schema::table('stock_movements', function (Blueprint $t) {
            $t->dropForeign('movement_receipt_fk');
            $t->dropUnique('receipt_product_once');
            $t->dropIndex('item_history_idx');
            $t->dropColumn(['receipt_id', 'item_name', 'item_code']);
        });
        Schema::drop('stock_receipts');
        Schema::table('products', function (Blueprint $t) {
            $t->dropIndex('product_review_idx');
            $t->dropIndex('product_balance_idx');
            $t->dropColumn(['reorder_milli', 'review_on']);
        });
        Schema::table('product_fields', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'inventory_role']);
            $t->dropColumn('inventory_role');
        });
    }
};
