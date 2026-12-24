<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL and MariaDB commit the preceding DDL even if the final CHECK fails.
        if (DB::getDriverName() === 'mysql' && Schema::hasColumn('attachments', 'ledger_entry_id')) {
            $this->verifyResumePoint();
            $this->constraint(true);

            return;
        }

        foreach (['tenants', 'subscription_plans'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->json('ledger_access')->nullable());
        }
        Schema::table('tenants', fn (Blueprint $t) => $t->json('ledger_preferences')->nullable());
        Schema::create('ledger_config', function (Blueprint $t) {
            $t->id();
            $t->json('rules');
            $t->timestamps();
        });
        DB::table('ledger_config')->insert(['id' => 1, 'rules' => '{}']);
        Schema::create('ledger_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('side', 10);
            $t->string('name', 150);
            $t->string('company', 150)->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('address', 500)->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('limit_minor')->nullable();
            $t->unsignedSmallInteger('days')->nullable();
            $t->boolean('active')->default(true);
            $t->char('identity_key', 64);
            $t->uuid('request_key');
            $t->bigInteger('balance')->default(0);
            $t->date('last_on')->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'side', 'identity_key']);
            $t->unique(['tenant_id', 'request_key']);
            $t->index(['tenant_id', 'side', 'active', 'name']);
            $t->index(['tenant_id', 'side', 'balance']);
        });
        Schema::table('invoice_payments', function (Blueprint $t) {
            $t->timestamp('reversed_at')->nullable();
            $t->unique(['tenant_id', 'id']);
        });
        Schema::create('ledger_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedBigInteger('account_id');
            $t->string('kind', 20);
            $t->string('bucket', 16);
            $t->bigInteger('delta');
            $t->bigInteger('residual');
            $t->date('posted_on');
            $t->date('due_on')->nullable();
            $t->string('reference', 100)->nullable();
            $t->string('description', 500);
            $t->text('notes')->nullable();
            $t->string('method', 20)->nullable();
            $t->string('reason', 500)->nullable();
            $t->string('override_reason', 500)->nullable();
            $t->uuid('request_key');
            $t->unique(['tenant_id', 'request_key']);
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'account_id', 'id'], 'le_account_key');
            $t->foreign(['tenant_id', 'account_id'])->references(['tenant_id', 'id'])->on('ledger_accounts');
            foreach (['invoice_id' => 'invoices', 'receipt_id' => 'stock_receipts', 'reversal_of' => 'ledger_entries'] as $column => $parent) {
                $t->unsignedBigInteger($column)->nullable();
                $t->unique(['tenant_id', $column]);
                $t->foreign(['tenant_id', $column])->references(['tenant_id', 'id'])->on($parent);
            }
            $t->timestamps();
            $t->index(['tenant_id', 'account_id', 'posted_on', 'id'], 'le_running');
            $t->index(['tenant_id', 'posted_on', 'id']);
            $t->index(['tenant_id', 'account_id', 'residual', 'due_on'], 'le_aging');
            $t->index(['tenant_id', 'due_on', 'residual']);
            $t->index(['tenant_id', 'created_at']);
        });
        Schema::create('ledger_allocations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->unsignedBigInteger('account_id');
            foreach (['charge_id', 'offset_id'] as $col) {
                $t->unsignedBigInteger($col);
                $t->foreign(['tenant_id', 'account_id', $col], 'la_'.$col)->references(['tenant_id', 'account_id', 'id'])->on('ledger_entries');
            }
            $t->unsignedBigInteger('payment_id')->nullable();
            $t->foreign(['tenant_id', 'payment_id'])->references(['tenant_id', 'id'])->on('invoice_payments');
            $t->unsignedBigInteger('amount');
            $t->timestamp('released_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ledger_reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->unsignedBigInteger('account_id');
            $t->foreign(['tenant_id', 'account_id'])->references(['tenant_id', 'id'])->on('ledger_accounts');
            $t->string('kind', 20);
            $t->timestamps();
            $t->index(['tenant_id', 'account_id', 'created_at']);
        });
        Schema::table('attachments', function (Blueprint $t) {
            $t->unsignedBigInteger('ledger_entry_id')->nullable();
            $t->unique(['tenant_id', 'ledger_entry_id']);
            $t->foreign(['tenant_id', 'ledger_entry_id'])->references(['tenant_id', 'id'])->on('ledger_entries');
        });
        $this->constraint(true);
    }

    private function verifyResumePoint(): void
    {
        foreach (['ledger_config', 'ledger_accounts', 'ledger_entries', 'ledger_allocations', 'ledger_reminders'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Cannot resume Digital Khata. Missing table $table.");
            }
        }

        $linked = collect(Schema::getForeignKeys('attachments'))->contains(fn (array $key) => $key['columns'] === ['tenant_id', 'ledger_entry_id']
            && $key['foreign_table'] === 'ledger_entries'
            && $key['foreign_columns'] === ['tenant_id', 'id']);
        if (! $linked || ! Schema::hasIndex('attachments', ['tenant_id', 'ledger_entry_id'], 'unique')
            || ! Schema::hasColumns('tenants', ['ledger_access', 'ledger_preferences'])
            || ! Schema::hasColumn('subscription_plans', 'ledger_access')
            || ! Schema::hasColumn('invoice_payments', 'reversed_at')
            || ! Schema::hasIndex('invoice_payments', ['tenant_id', 'id'], 'unique')
            || ! DB::table('ledger_config')->where('id', 1)->exists()) {
            throw new RuntimeException('Cannot resume Digital Khata. Review the incomplete ledger schema.');
        }
    }

    private function constraint(bool $enabled): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        $extra = $enabled ? " OR (kind='evidence' AND tenant_id IS NOT NULL AND product_id IS NULL AND post_id IS NULL AND ledger_entry_id IS NOT NULL)" : '';
        $guard = $enabled ? 'ledger_entry_id IS NULL AND ' : '';
        $from = $enabled ? 'attachments_owner' : 'attachments_ledger_owner';
        $to = $enabled ? 'attachments_ledger_owner' : 'attachments_owner';
        $checks = DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'attachments')
            ->where('CONSTRAINT_TYPE', 'CHECK')
            ->pluck('CONSTRAINT_NAME');
        if ($checks->contains($to) && ! $checks->contains($from)) {
            return;
        }
        $drop = DB::connection()->isMaria() ? 'DROP CONSTRAINT' : 'DROP CHECK';
        DB::statement("ALTER TABLE attachments $drop $from, ADD CONSTRAINT $to CHECK (($guard ((kind='logo' AND tenant_id IS NOT NULL AND product_id IS NULL AND post_id IS NULL) OR (kind='image' AND tenant_id IS NOT NULL AND product_id IS NOT NULL AND post_id IS NULL) OR (kind='cover' AND tenant_id IS NULL AND product_id IS NULL AND post_id IS NOT NULL))) $extra)");
    }

    public function down(): void
    {
        if (DB::table('ledger_accounts')->exists() || DB::table('invoice_payments')->whereNotNull('reversed_at')->exists()) {
            throw new RuntimeException('Preserve ledger history. Disable the module instead.');
        }
        $this->constraint(false);
        Schema::table('attachments', function (Blueprint $t) {
            $t->dropForeign(['tenant_id', 'ledger_entry_id']);
            $t->dropUnique(['tenant_id', 'ledger_entry_id']);
            $t->dropColumn('ledger_entry_id');
        });
        foreach (['ledger_reminders', 'ledger_allocations', 'ledger_entries', 'ledger_accounts', 'ledger_config'] as $table) {
            Schema::drop($table);
        }
        Schema::table('invoice_payments', function (Blueprint $t) {
            $t->dropUnique(['tenant_id', 'id']);
            $t->dropColumn('reversed_at');
        });
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(['ledger_access', 'ledger_preferences']));
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropColumn('ledger_access'));
    }
};
