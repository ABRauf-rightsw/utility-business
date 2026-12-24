<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', fn (Blueprint $t) => $t->string('logo')->nullable());
        Schema::create('product_fields', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->string('label', 60);
            $t->string('type', 24);
            $t->boolean('required');
            $t->boolean('visible');
            $t->timestamps();
            $t->unique(['tenant_id', 'label']);
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->string('name', 150);
            $t->string('sku', 64);
            $t->json('attributes');
            $t->string('image')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'sku']);
            $t->index(['tenant_id', 'id']);
        });
        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title', 160);
            $t->string('slug', 180)->unique();
            $t->string('category', 60);
            $t->text('body');
            $t->string('cover')->nullable();
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });
        $old = DB::table('pages')->whereSlug('blog')->first();
        if ($old) {
            DB::table('posts')->insert(['title' => 'Preparing a clean product list', 'slug' => 'clean-product-list', 'category' => 'Catalog', 'body' => $old->body, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            DB::table('pages')->whereSlug('blog')->update(['body' => 'Practical guides for running a business in Pakistan.']);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_fields');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn('logo'));
    }
};
