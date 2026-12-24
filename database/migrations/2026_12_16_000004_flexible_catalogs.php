<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $t) {
            $t->json('catalog')->nullable();
            $t->unsignedInteger('catalog_version')->default(0);
        });
        Schema::table('product_fields', function (Blueprint $t) {
            $t->json('choices')->nullable();
            $t->unsignedSmallInteger('position')->default(100);
            $t->boolean('archived')->default(false);
        });
        Schema::table('products', fn (Blueprint $t) => $t->unsignedInteger('catalog_version')->default(0));
        Schema::create('catalog_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->unsignedInteger('version');
            $t->json('definition');
            $t->timestamps();
            $t->unique(['tenant_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalog_versions');
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('catalog_version'));
        Schema::table('product_fields', fn (Blueprint $t) => $t->dropColumn(['choices', 'position', 'archived']));
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(['catalog', 'catalog_version']));
    }
};
