<?php

namespace Tests\Feature;

use App\Models\LedgerEntry;
use App\Models\LiveDemoWorkspace;
use App\Models\Membership;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Database\Seeders\LiveDemoSeeder;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LiveDemoTest extends TestCase
{
    public function test_repeatable_demo_and_confirmed_cleanup_preserve_unregistered_business(): void
    {
        $unrelated = User::factory()->create();
        $tenant = new Tenant;
        $tenant->forceFill(['name' => '[DEMO] Lookalike', 'industry' => 'Grocery', 'phone' => '00000000000', 'city' => 'Karachi'])->save();
        $member = new Membership;
        $member->forceFill(['user_id' => $unrelated->id, 'tenant_id' => $tenant->id, 'role' => 'owner'])->save();

        $this->app->bind(LiveDemoSeeder::class, fn () => new class extends LiveDemoSeeder
        {
            protected function fixtures(): array
            {
                return array_slice(parent::fixtures(), 0, 2);
            }
        });
        $password = Str::random(8);
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('db:seed', ['--class' => LiveDemoSeeder::class, '--force' => true])
                ->expectsQuestion('Shared demo password (8–72 bytes, use the same password to resume)', $password)
                ->assertSuccessful();
        }
        $this->assertDatabaseCount('live_demo_workspaces', 2);
        $this->assertDatabaseCount('invoices', 24);
        $this->assertDatabaseCount('ledger_accounts', 24);
        $this->assertDatabaseCount('ledger_entries', 72);
        $this->assertDatabaseCount('users', 3);
        $ctx = app(TenantContext::class);
        $previous = null;
        foreach (LiveDemoWorkspace::all() as $demo) {
            $this->artisan('demo:logins')->expectsOutputToContain($demo->owner->email)->assertSuccessful();
            $this->post('/login', ['email' => $demo->owner->email, 'password' => $password])->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertOk()->assertSee($demo->industry);
            $this->post('/logout');
            $ctx->resolve($demo->user_id, $demo->tenant_id);
            $this->assertSame(24, Product::count());
            $this->assertSame(99000, Product::whereSku('DEMO-001')->sole()->stock_milli);
            $this->assertSame(36, LedgerEntry::count());
            if ($previous) {
                $this->assertNull(LedgerEntry::find($previous));
            }
            $entry = LedgerEntry::firstOrFail();
            $previous = $entry->id;
            try {
                $entry->delete();
                $this->fail('Normal ledger deletes must be denied.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
            $ctx->clear();
        }
        $this->artisan('demo:clear')->expectsQuestion('Type DELETE DEMOS to continue', 'no')->assertFailed();
        $this->assertDatabaseCount('live_demo_workspaces', 2);
        $this->artisan('demo:clear')->expectsQuestion('Type DELETE DEMOS to continue', 'DELETE DEMOS')->assertSuccessful();
        foreach (['live_demo_workspaces', 'invoices', 'products', 'ledger_entries', 'ledger_accounts', 'stock_movements', 'activities'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('memberships', ['tenant_id' => $tenant->id, 'user_id' => $unrelated->id]);
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id]);
    }
}
