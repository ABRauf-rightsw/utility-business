<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memberships', function (Blueprint $table) {
            $table->json('permissions')->nullable();
            $table->boolean('enabled')->default(true);
            $table->boolean('owner_provisioned')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('memberships', fn (Blueprint $table) => $table->dropColumn(['permissions', 'enabled', 'owner_provisioned']));
    }
};
