<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $t) {
            $t->foreignId('subscription_plan_id')->nullable()->constrained();
        });
        Schema::create('payment_accounts', function (Blueprint $t) {
            $t->id();
            $t->string('provider')->unique();
            $t->text('title')->nullable();
            $t->text('number')->nullable();
            $t->boolean('active')->default(false);
            $t->timestamps();
        });
        foreach (['EasyPaisa', 'JazzCash', 'Meezan Bank'] as $provider) {
            DB::table('payment_accounts')->insert(['provider' => $provider, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::create('subscription_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('subscription_plan_id')->constrained();
            $t->string('plan_name');
            $t->unsignedSmallInteger('months');
            $t->unsignedBigInteger('price_minor');
            $t->foreignId('payment_account_id')->constrained();
            $t->text('destination');
            $t->text('reference');
            $t->date('paid_on');
            $t->char('reference_key', 64)->nullable()->unique();
            $t->string('status', 16)->default('pending');
            $t->boolean('pending_slot')->nullable()->default(true);
            $t->unique(['tenant_id', 'pending_slot']);
            $t->index(['status', 'id']);
            $t->index(['tenant_id', 'id']);
            $t->foreignId('reviewed_by')->nullable()->constrained('users');
            $t->dateTime('reviewed_at')->nullable();
            $t->unsignedBigInteger('received_minor')->nullable();
            $t->string('reason')->nullable();
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->timestamps();
        });
        foreach (require database_path('data/manual_billing.php') as $slug => [$previous,$replacement]) {
            DB::table('pages')->where('slug', $slug)->whereNull('draft')->where('body', $previous)->update(['body' => $replacement, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_requests');
        Schema::dropIfExists('payment_accounts');
        Schema::table('tenants', fn (Blueprint $t) => $t->dropConstrainedForeignId('subscription_plan_id'));
    }
};
