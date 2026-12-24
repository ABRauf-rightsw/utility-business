<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('live_demo_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->unique()->constrained();
            $table->foreignId('user_id')->unique()->constrained();
            $table->string('industry')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        if (DB::table('live_demo_workspaces')->exists()) {
            throw new RuntimeException('Remove live demos before removing their registry.');
        }
        Schema::drop('live_demo_workspaces');
    }
};
