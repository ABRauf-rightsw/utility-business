<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    private function owner()
    {
        $user = User::factory()->create();
        $id = DB::table('tenants')->insertGetId(['name' => 'Market', 'industry' => 'Retail', 'phone' => '00000000000', 'city' => 'Multan', 'status' => 'active', 'expires_at' => now()->addMonth()]);
        DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $user->id, 'role' => 'owner']);

        return $user;
    }

    private function bill(array $lines): array
    {
        return ['request_key' => (string) Str::uuid(), 'customer' => 'Walk-in', 'items' => $lines];
    }

    public function test_dynamic_stock_sales_replay_edits_and_tenant_boundaries()
    {
        $first = $this->owner();
        $other = $this->owner();
        $url = '/workspace/1';
        $this->actingAs($first)->post("$url/catalog", ['name' => 'Rice', 'sku' => 'R1'])->assertSessionHasNoErrors();
        $this->postJson("$url/fields", ['label' => 'Stock', 'type' => 'number'])->assertOk()->assertJson(['saved' => true]);
        $this->postJson("$url/fields", ['label' => 'Sale unit', 'type' => 'text'])->assertOk();
        $this->get("$url/catalog/1/edit?q=Rice")->assertOk()->assertSee('item-modal')->assertSee('field-modal')->assertSee('value="Rice"', false)->assertSee('fields[f1]')->assertSee('fields[f2]');
        $draft = ['name' => 'Rice', 'sku' => 'R1', 'fields' => ['f1' => '1000', 'f2' => 'kg'], 'version' => 2];
        $this->patch("$url/catalog/1", $draft)->assertSessionHasNoErrors();
        $payload = $this->bill([['product_id' => 1, 'quantity' => 6, 'price' => '1.50'], ['description' => 'rice', 'quantity' => 4, 'price' => '1.50']]);
        foreach ([1, 2] as $try) {
            $this->post("$url/invoices", $payload)->assertRedirect("$url/invoices/1");
        }
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_milli' => 990000, 'sale_unit' => 'kg']);
        $this->assertSame('990', json_decode(DB::table('products')->value('attributes'), true)['f1']);
        $this->assertDatabaseCount('stock_movements', 2);
        $this->assertDatabaseHas('stock_movements', ['delta_milli' => -10000, 'balance_milli' => 990000, 'invoice_id' => 1]);
        $this->get("$url/catalog/1/stock")->assertOk()->assertSee('990 kg')->assertSee('INV-000001');
        $this->get("$url/sales?period=week&q=Rice")->assertOk()->assertSee('10 kg')->assertSee('990 kg')->assertSee('15.00');
        $this->get("$url/invoices?q=R1&period=month")->assertSee('INV-000001');
        $this->get("$url/invoices?q=Missing")->assertDontSee('INV-000001');
        $this->patch("$url/catalog/1", $draft + ['balance' => 1000000])->assertSessionHasErrors('stock');
        $draft['fields']['f1'] = '995.125';
        $this->patch("$url/catalog/1", $draft + ['balance' => 990000])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('stock_movements', ['reason' => 'adjustment', 'delta_milli' => 5125]);
        $this->actingAs($other)->get('/workspace/2/catalog/1/stock')->assertNotFound();
        $this->delete('/workspace/2/catalog/1')->assertNotFound();
        $this->get('/workspace/2/sales?q=Rice')->assertOk()->assertDontSee('10 kg');
        $this->getJson('/workspace/2/invoices/new?q=Rice')->assertJsonCount(0, 'results');
        $this->actingAs($first)->delete("$url/catalog/1")->assertRedirect("$url/catalog");
        $this->assertSoftDeleted('products', ['id' => 1]);
        $this->get("$url/catalog")->assertDontSee('Rice');
        $this->getJson("$url/invoices/new")->assertJsonCount(0, 'results');
        $this->get("$url/invoices/1")->assertSee('Rice');
        $this->get("$url/sales?period=month")->assertSee('10 kg')->assertSee('Deleted');
        $this->post("$url/invoices", $this->bill($payload['items']))->assertSessionHasErrors('items.0.product_id');
    }

    public function test_atomic_shortage_fractional_quantity_and_custom_items()
    {
        $this->actingAs($this->owner());
        $this->post('/workspace/1/catalog', ['name' => 'Flour', 'sku' => 'F', 'stock' => '1.125', 'sale_unit' => 'kg'])->assertSessionHasNoErrors();
        $custom = ['description' => 'Packaging', 'quantity' => 1, 'price' => '5'];
        $line = ['product_id' => 1, 'quantity' => '0.625', 'price' => '1.00'];
        $this->post('/workspace/1/invoices', $this->bill([$custom, $line, $line]))->assertSessionHasErrors('items.1.quantity');
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('products', ['stock_milli' => 1125]);
        $this->post('/workspace/1/invoices', $this->bill([$custom, $line, $custom]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['name' => 'Packaging', 'source' => 'invoice', 'stock_milli' => null]);
        $this->assertDatabaseHas('products', ['stock_milli' => 500]);
        $this->assertDatabaseHas('invoices', ['number' => 'INV-000001', 'total_minor' => 1063]);
        $this->assertDatabaseHas('invoice_items', ['quantity' => '0.625', 'total_minor' => 63]);
        $this->get('/workspace/1/catalog')->assertSee('Custom')->assertSee('Packaging');
        $this->get('/workspace/1/sales?q=Flour&period=month')->assertSee('0.625 kg')->assertSee('0.63')->assertDontSee('10.63');

        $this->actingAs($this->owner())->post('/workspace/2/invoices', $this->bill([$custom]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['tenant_id' => 2, 'name' => 'Packaging']);
    }

    public function test_date_ranges_and_paged_lookup()
    {
        $this->travelTo(now()->startOfMonth()->addDays(21)->setTime(12, 0));
        $this->actingAs($this->owner());
        $this->travel(-10)->days();
        $lines = [];
        for ($i = 1; $i <= 17; $i++) {
            $lines[] = ['description' => sprintf('Item %02d', $i), 'price' => '2', 'quantity' => '1'];
        }
        $this->post('/workspace/1/invoices', $this->bill($lines))->assertSessionHasNoErrors();
        $this->travel(10)->days();
        $this->get('/workspace/1/sales?period=week')->assertDontSee('Item 01');
        $this->get('/workspace/1/sales?period=month&sales=2')->assertSee('Item 17')->assertSee('period=month');
        $this->get('/workspace/1/invoices?period=week')->assertDontSee('INV-000001');
        $this->get('/workspace/1/invoices?period=month')->assertSee('INV-000001');
        $this->getJson('/workspace/1/invoices/new?q=Item&page=2')->assertJsonCount(5, 'results');
        $this->get('/workspace/1/catalog?q=Item&page=2')->assertSee('Item 01')->assertDontSee('Item 17');
    }
}
