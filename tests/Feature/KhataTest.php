<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class KhataTest extends TestCase
{
    private function owner()
    {
        $user = User::factory()->create();
        $id = DB::table('tenants')->insertGetId(['name' => 'Demo Kiryana', 'industry' => 'Grocery', 'phone' => '00000000000', 'city' => 'Multan', 'status' => 'active', 'expires_at' => now()->addMonth()]);
        DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $user->id, 'role' => 'owner']);

        return $user;
    }

    private function bill()
    {
        return ['customer' => 'Demo Tea Corner', 'customer_phone' => '00000000011', 'request_key' => (string) Str::uuid(), 'items' => [['description' => 'Basmati rice', 'quantity' => '2.500', 'price' => '300.50']]];
    }

    public function test_collections_and_isolation()
    {
        $first = $this->owner();
        $other = $this->owner();
        $this->actingAs($first);
        $url = '/workspace/1';
        $this->get("$url/invoices/new")->assertOk()->assertSee('Customer payment');
        $bill = $this->bill() + ['mode' => 'partial', 'method' => 'cash', 'amount' => '250.25', 'due_on' => now('Asia/Karachi')->addDay()->toDateString()];
        $this->post("$url/invoices", $bill)->assertSessionHasNoErrors()->assertRedirect("$url/invoices/1");
        $this->post("$url/invoices", $bill)->assertRedirect();
        $this->assertDatabaseCount('invoice_payments', 1);
        $this->assertDatabaseHas('invoices', ['balance_minor' => 50100]);
        $this->get("$url/khata")->assertOk()->assertSee('PKR 501.00')->assertSee('PKR 250.25');
        $this->get("$url/khata?view=collections")->assertOk()->assertSee('Demo Tea Corner');
        $this->get("$url/invoices/1")->assertOk()->assertSee('250.25');
        $this->travel(2)->days();
        $this->get("$url/khata?view=overdue&q=00000000011")->assertOk()->assertSee('Demo Tea Corner');
        $path = "$url/invoices/1/payments";
        $data = ['mode' => 'full', 'method' => 'jazzcash', 'request_key' => (string) Str::uuid(), 'expected' => '50100', 'user_id' => $other->id, 'tenant_id' => 2];
        $this->post($path, ['mode' => 'partial', 'amount' => '501.01'] + $data)->assertSessionHasErrors('amount');
        $this->post($path, ['received_on' => '2020-01-01'] + $data)->assertSessionHasErrors('received_on');
        $this->post($path, ['expected' => 10] + $data)->assertSessionHasErrors('amount');
        $this->flushSession();
        $this->actingAs($other)->get("$url/khata")->assertNotFound();
        $this->get('/workspace/2/khata')->assertDontSee('Demo Tea Corner');
        $this->post('/workspace/2/invoices/1/payments', $data)->assertNotFound();
        $staff = User::factory()->create();
        DB::table('memberships')->insert(['tenant_id' => 1, 'user_id' => $staff->id, 'role' => 'employee', 'permissions' => '["issueInvoices"]']);
        $this->flushSession();
        $this->actingAs($staff)->get("$url/khata")->assertForbidden();
        $this->post($path, $data)->assertForbidden();
        $this->flushSession();
        $this->actingAs($first)->post($path, $data)->assertSessionHasNoErrors();
        $this->post($path, $data)->assertRedirect();
        $this->assertDatabaseCount('invoice_payments', 2);
        $this->assertDatabaseHas('invoice_payments', ['tenant_id' => 1, 'user_id' => $first->id, 'method' => 'jazzcash', 'amount_minor' => 50100]);
        $this->assertDatabaseHas('invoices', ['balance_minor' => 0, 'due_on' => null]);
        $this->get("$url/khata?view=paid")->assertSee('Demo Tea Corner');
        $this->get("$url/khata?view=collections")->assertSee('JazzCash')->assertDontSee('250.25');
    }

    public function test_credit_rollback_and_paging()
    {
        $this->actingAs($this->owner());
        $base = '/workspace/1';
        $this->post("$base/invoices", $this->bill() + ['mode' => 'credit'])->assertSessionHasErrors('due_on');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('products', 0);
        $this->post("$base/invoices", $this->bill())->assertSessionHasNoErrors();
        $this->get("$base/khata?view=unknown")->assertSee('Demo Tea Corner');
        $id = DB::table('invoices')->value('id');
        $entry = ['request_key' => (string) Str::uuid(), 'expected' => 'unknown', 'mode' => 'credit', 'due_on' => now('Asia/Karachi')->addDays(7)->toDateString()];
        $this->post("$base/invoices/$id/payments", $entry)->assertSessionHasNoErrors();
        for ($i = 0; $i < 16; $i++) {
            $this->post("$base/invoices", ['customer' => "Demo shop $i"] + $this->bill() + $entry)->assertSessionHasNoErrors();
        }
        $this->get("$base/khata?q=Demo")->assertOk()->assertSee('page=2')->assertSee('ledger-pager');
        $this->get("$base/khata?q=Demo&page=2")->assertOk()->assertSee('Demo shop 15');
        $this->assertDatabaseCount('invoice_payments', 0);
        $this->assertSame('100,000,000,000,000,000.01', Invoice::amount('10000000000000000001'));
    }

    public function test_csv_scopes_filters_and_spreadsheet_text()
    {
        $owner = $this->owner();
        $other = $this->owner();
        foreach ([[$owner, 1, '=Unsafe'], [$other, 2, 'Other outlet']] as [$who,$id,$name]) {
            $this->flushSession();
            $this->actingAs($who)->post("/workspace/$id/invoices", ['customer' => $name] + $this->bill() + ['mode' => 'partial', 'method' => 'easypaisa', 'amount' => '100', 'due_on' => now('Asia/Karachi')->toDateString()])->assertSessionHasNoErrors();
        }
        $this->get('/workspace/1/khata?export=1')->assertNotFound();
        $this->flushSession();
        $this->actingAs($owner);
        $base = '/workspace/1/khata';
        $this->get($base.'?q=Unsafe')->assertSee('Matching balance PKR 651.25');
        foreach (['open' => '651.25', 'collections' => '100.00'] as $view => $amount) {
            $csv = $this->get($base.'?export=1&view='.$view)->assertOk()->streamedContent();
            $this->assertStringContainsString("'=Unsafe", $csv);
            $this->assertStringContainsString($amount, $csv);
            $this->assertStringNotContainsString('Other outlet', $csv);
        }
        $this->assertStringNotContainsString('Unsafe', $this->get($base.'?export=1&q=unmatched')->streamedContent());
        $staff = User::factory()->create();
        DB::table('memberships')->insert(['tenant_id' => 1, 'user_id' => $staff->id, 'role' => 'employee', 'permissions' => '["collectPayments"]']);
        $this->flushSession();
        $this->actingAs($staff)->get($base)->assertOk()->assertDontSee('Download filtered CSV');
        $this->get($base.'?export=1')->assertForbidden();
    }
}
