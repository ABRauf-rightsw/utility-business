<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('subscription_plan_id')->nullable()->constrained();
            $table->string('label', 60);
            $table->string('reason', 240);
            $table->dateTime('previous_expiry')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->timestamps();
            $table->index(['tenant_id', 'id']);
            $table->index(['tenant_id', 'ends_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('access_grants')->exists()) {
            throw new RuntimeException('Preserve the business access history.');
        }
        Schema::drop('access_grants');
    }
};
