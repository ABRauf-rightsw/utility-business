<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\LedgerEntry;
use App\Models\Membership;
use App\Models\Product;
use App\Models\SeededBusiness;
use App\Models\StockReceipt;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Database\Seeders\MarketBusinessSeeder;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class MarketBusinessTest extends TestCase
{
    public function test_market_seed_links_balances_and_cleanup_preserves_unregistered_business(): void
    {
        $unrelated = User::factory()->create();
        $tenant = new Tenant;
        $tenant->forceFill(['name' => '[DEMO] Lookalike', 'industry' => 'Grocery', 'phone' => '00000000000', 'city' => 'Karachi'])->save();
        $member = new Membership;
        $member->forceFill(['user_id' => $unrelated->id, 'tenant_id' => $tenant->id, 'role' => 'owner'])->save();

        $this->app->bind(MarketBusinessSeeder::class, fn () => new class extends MarketBusinessSeeder
        {
            protected function fixtures(): array
            {
                return array_slice(parent::fixtures(), 0, 2);
            }
        });
        $password = Str::random(8);
        for ($i = 0; $i < 2; $i++) {
            $this->artisan('db:seed', ['--class' => MarketBusinessSeeder::class, '--force' => true])
                ->expectsQuestion('Shared business password (8–72 bytes, use the same password to resume)', $password)
                ->assertSuccessful();
        }
        $this->assertDatabaseCount('seeded_businesses', 2);
        $this->assertDatabaseCount('invoices', 24);
        $this->assertDatabaseCount('ledger_accounts', 24);
        $this->assertDatabaseCount('ledger_entries', 64);
        $this->assertDatabaseCount('live_demo_workspaces', 0);
        $this->artisan('demo:clear')->assertSuccessful();
        $this->assertDatabaseHas('tenants', ['name' => 'Sehat Medical Store']);
        $this->assertDatabaseHas('tenants', ['name' => 'Lahore Dastarkhwan']);
        $this->assertDatabaseCount('users', 3);
        $ctx = app(TenantContext::class);
        $previous = null;
        foreach (SeededBusiness::all() as $demo) {
            $this->artisan('market:logins')->expectsOutputToContain($demo->owner->email)->assertSuccessful();
            $this->post('/login', ['email' => $demo->owner->email, 'password' => $password])->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertOk()->assertSee($demo->industry);
            $this->post('/logout');
            $ctx->resolve($demo->user_id, $demo->tenant_id);
            $this->assertSame(24, Product::count());
            $this->assertSame(99000, Product::oldest('id')->firstOrFail()->stock_milli);
            $this->assertSame(32, LedgerEntry::count());
            $this->assertSame(12, Invoice::whereIsSample(false)->count());
            $this->assertSame(8, LedgerEntry::whereNotNull('invoice_id')->count());
            foreach (Invoice::where('balance_minor', '>', 0)->get() as $bill) {
                $charge = LedgerEntry::whereInvoiceId($bill->id)->sole();
                $this->assertSame($bill->balance_minor, $charge->residual);
                $this->assertSame($bill->customer, $charge->account->name);
            }
            $this->assertSame(6, StockReceipt::count());
            foreach (StockReceipt::all() as $receipt) {
                $this->assertSame($receipt->supplier, LedgerEntry::whereReceiptId($receipt->id)->sole()->account->name);
            }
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
        $unrelated->platform_role = 'super';
        $unrelated->save();
        $path = '/platform/access/'.$demo->tenant_id;
        $version = $this->actingAs($unrelated)->get($path)->assertOk()->viewData('version');
        $this->post($path, ['version' => $version, 'access' => 'trial', 'reason' => 'Test renewal', 'confirm' => 1])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('access_grants', 1);
        $this->post('/logout');
        $this->artisan('market:clear')->expectsQuestion('Type DELETE SEEDED BUSINESSES to continue', 'no')->assertFailed();
        $this->assertDatabaseCount('seeded_businesses', 2);
        $this->artisan('market:clear')->expectsQuestion('Type DELETE SEEDED BUSINESSES to continue', 'DELETE SEEDED BUSINESSES')->assertSuccessful();
        foreach (['seeded_businesses', 'invoices', 'products', 'ledger_entries', 'ledger_accounts', 'stock_movements', 'activities', 'access_grants'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('memberships', ['tenant_id' => $tenant->id, 'user_id' => $unrelated->id]);
        $this->assertDatabaseHas('tenants', ['id' => $tenant->id]);
    }
}
