<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('platform_role')->nullable());
        Schema::create('tenants', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('industry');
            $t->string('city');
            $t->string('phone');
            $t->string('status')->default('pending')->index();
            $t->timestamp('expires_at')->nullable()->index();
            $t->string('currency', 3)->default('PKR');
            $t->string('timezone')->default('Asia/Karachi');
            $t->timestamps();
        });
        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('role');
            $t->timestamps();
            $t->unique(['user_id', 'tenant_id']);
        });
        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('action');
            $t->timestamps();
            $t->index(['tenant_id', 'id']);
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->string('slug')->primary();
            $t->string('title');
            $t->text('body');
            $t->text('draft')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pages', 'activities', 'memberships', 'tenants'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('platform_role'));
    }
};
