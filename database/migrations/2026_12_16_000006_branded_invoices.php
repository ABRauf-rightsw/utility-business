<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $t) {
            $t->string('address')->nullable();
            $t->string('contact_email')->nullable();
            $t->string('invoice_footer', 500)->nullable();
            $t->unsignedBigInteger('invoice_sequence')->default(0);
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('number', 40);
            $t->uuid('request_key');
            $t->boolean('is_sample')->default(false);
            $t->date('issued_on');
            $t->string('customer');
            $t->string('customer_phone')->nullable();
            $t->string('business_name');
            $t->string('business_phone');
            $t->string('business_city');
            $t->string('business_address')->nullable();
            $t->string('business_email')->nullable();
            $t->string('footer', 500)->nullable();
            $t->unsignedBigInteger('logo_attachment_id')->nullable();
            $t->char('currency', 3);
            $t->unsignedBigInteger('total_minor');
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'number']);
            $t->unique(['tenant_id', 'request_key']);
            $t->foreign(['tenant_id', 'logo_attachment_id'])->references(['tenant_id', 'id'])->on('attachments');
        });
        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->unsignedBigInteger('invoice_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->string('description');
            $t->string('sku')->nullable();
            $t->unsignedInteger('quantity');
            $t->unsignedBigInteger('unit_price_minor');
            $t->unsignedBigInteger('total_minor');
            $t->timestamps();
            $t->foreign(['tenant_id', 'invoice_id'])->references(['tenant_id', 'id'])->on('invoices');
            $t->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(['address', 'contact_email', 'invoice_footer', 'invoice_sequence']));
    }
};
