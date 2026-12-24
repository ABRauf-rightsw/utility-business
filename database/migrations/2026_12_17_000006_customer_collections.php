<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->unsignedBigInteger('balance_minor')->nullable();
            $t->date('due_on')->nullable();
            $t->index(['tenant_id', 'is_sample', 'due_on', 'id', 'balance_minor'], 'invoice_due_list');
            $t->index(['tenant_id', 'is_sample', 'balance_minor', 'id'], 'invoice_balance_list');
        });
        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->unsignedBigInteger('invoice_id');
            $t->foreign(['tenant_id', 'invoice_id'])->references(['tenant_id', 'id'])->on('invoices')->restrictOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->uuid('request_key');
            $t->unique(['tenant_id', 'request_key']);
            $t->unsignedBigInteger('amount_minor');
            $t->string('method', 20);
            $t->date('received_on');
            $t->timestamps();
            $t->index(['tenant_id', 'invoice_id', 'id']);
            $t->index(['tenant_id', 'received_on', 'method', 'invoice_id', 'amount_minor'], 'daily_collections');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_payments');
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropIndex('invoice_due_list');
            $t->dropIndex('invoice_balance_list');
            $t->dropColumn(['balance_minor', 'due_on']);
        });
    }
};
