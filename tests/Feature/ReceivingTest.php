<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReceivingTest extends TestCase
{
    private function business()
    {
        $owner = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'Sample', 'industry' => 'Retail', 'phone' => '00000000000', 'city' => 'Multan', 'status' => 'active', 'expires_at' => now()->addMonth()]);
        DB::table('memberships')->insert(['user_id' => $owner->id, 'tenant_id' => $tenant, 'role' => 'owner']);

        return $owner;
    }

    private function delivery(array $amounts): array
    {
        return ['supplier' => 'Sample supplier', 'reference' => 'SL-009', 'quantities' => $amounts, 'request_key' => (string) Str::uuid()];
    }

    public function test_thresholds_stable_field_roles_dates_and_delivery_history()
    {
        $owner = $this->business();
        $this->actingAs($owner);
        $base = '/workspace/1';
        foreach (['Stock' => 'number', 'Minimum stock' => 'number', 'Expiry date' => 'date', 'Sale unit' => 'text'] as $label => $type) {
            $this->post("$base/fields", compact('label', 'type'))->assertSessionHasNoErrors();
        }
        $this->patch("$base/fields/1", ['action' => 'save', 'label' => 'Quantity available', 'type' => 'number'])->assertSessionHasNoErrors();
        $this->patch("$base/fields/2", ['action' => 'save', 'label' => 'Restock below', 'type' => 'number'])->assertSessionHasNoErrors();
        $this->post("$base/fields", ['type' => 'number', 'label' => 'Stock'])->assertSessionHasErrors('label');
        $today = now('Asia/Karachi');
        foreach ([['Rice', '3.25', '3.25', 30], ['Flour', '0', '1', 1], ['Pulses', '5', '1', 31], ['Sugar', null, null, -1]] as [$name,$qty,$min,$offset]) {
            $this->post("$base/catalog", ['name' => $name, 'sku' => $name, 'fields' => ['f1' => $qty, 'f2' => $min, 'f3' => $today->copy()->addDays($offset)->toDateString(), 'f4' => 'kg']])->assertSessionHasNoErrors();
        }
        $this->get("$base/inventory?filter=review")->assertOk()->assertSee('Rice')->assertSee('Sugar')->assertSee('Past date')->assertDontSee('Flour')->assertDontSee('Pulses');
        $this->get("$base/inventory?filter=low")->assertSee('Rice')->assertDontSee('Flour')->assertDontSee('Sugar');
        $this->get("$base/inventory?filter=untracked")->assertSee('Sugar')->assertDontSee('Rice');
        $this->get("$base/inventory?filter=out")->assertSee('Flour')->assertDontSee('Rice');
        $this->get("$base/receipts/new?item=1")->assertOk()->assertSee('quantities[1]');
        $this->getJson("$base/receipts/new?q=Rice")->assertJsonCount(1, 'items');
        $payload = $this->delivery([1 => '1.125', 2 => '2']);
        $this->post("$base/receipts", $payload + ['tenant_id' => 2, 'user_id' => 66])->assertRedirect("$base/receipts/1");
        $this->post("$base/receipts", $payload)->assertRedirect("$base/receipts/1");
        $this->assertDatabaseCount('stock_receipts', 1);
        $this->assertDatabaseHas('stock_receipts', ['tenant_id' => 1, 'user_id' => $owner->id]);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_milli' => 4375]);
        $this->assertDatabaseHas('products', ['id' => 2, 'stock_milli' => 2000]);
        $this->assertSame('4.375', json_decode(DB::table('products')->where('id', 1)->value('attributes'), true)['f1']);
        $this->assertDatabaseHas('stock_movements', ['reason' => 'delivery', 'delta_milli' => 1125, 'balance_milli' => 4375, 'product_id' => 1, 'receipt_id' => 1]);
        $this->get("$base/inventory?filter=low")->assertDontSee('Rice');
        $this->get("$base/receipts?q=Rice")->assertOk()->assertSee('GR-000001');
        $this->get("$base/catalog/1/stock")->assertSee('GR-000001');
        $this->post("$base/receipts", $this->delivery([1 => '1']))->assertSessionHasErrors('reference');
        $payload['quantities'] = [1 => '2'];
        $this->post("$base/receipts", $payload)->assertSessionHasErrors('request_key');
        $this->post("$base/invoices", ['customer' => 'Walk in', 'request_key' => (string) Str::uuid(), 'items' => [['product_id' => 1, 'price' => '100', 'quantity' => '1.125']]])->assertSessionHasNoErrors();
        $this->get("$base/inventory?filter=low")->assertSee('Rice');
        $this->delete("$base/catalog/1");
        $this->get("$base/receipts/1")->assertOk()->assertSee('Rice')->assertSee('4.375 kg')->assertSee('SL-009');
    }

    public function test_opening_counts_are_scoped_skip_blank_and_never_overwrite_stock()
    {
        $owner = $this->business();
        $other = $this->business();
        $this->actingAs($owner)->post('/workspace/1/fields', ['label' => 'Sale unit', 'type' => 'select', 'choices' => 'kg,pack']);
        foreach (['A', 'B', 'C'] as $name) {
            $this->post('/workspace/1/catalog', compact('name') + ['sku' => $name]);
        }
        $this->actingAs($other)->post('/workspace/2/catalog', ['name' => 'Foreign', 'sku' => 'D']);
        $this->actingAs($owner)->get('/workspace/1/inventory?filter=untracked')->assertOk()->assertSee('Save opening counts')->assertDontSee('Foreign');
        $url = '/workspace/1/inventory/opening';
        $row = ['quantity' => '2.125', 'unit' => 'kg'];
        $this->post($url, ['version' => 1, 'counts' => [1 => $row, 4 => $row]])->assertSessionHasErrors('counts');
        $this->post($url, ['version' => 1, 'counts' => [1 => $row, 2 => ['quantity' => 1, 'unit' => 'invalid']]])->assertSessionHasErrors('counts');
        $this->assertDatabaseCount('stock_movements', 0);
        $payload = ['version' => 1, 'counts' => [1 => $row, 2 => ['quantity' => '0', 'unit' => 'pack'], 3 => ['quantity' => '']]];
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->post($url, $payload)->assertSessionHasErrors('counts');
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_milli' => 2125, 'sale_unit' => 'kg']);
        $this->assertDatabaseHas('products', ['id' => 2, 'stock_milli' => 0]);
        $this->assertDatabaseHas('products', ['id' => 3, 'stock_milli' => null]);
        $this->assertDatabaseCount('stock_movements', 2);
    }

    public function test_receiving_is_atomic_scoped_and_requires_permission()
    {
        $one = $this->business();
        $two = $this->business();
        $this->actingAs($one)->post('/workspace/1/catalog', ['sku' => '1', 'name' => 'First product', 'stock' => '4', 'reorder' => 5])->assertSessionHasNoErrors();
        $this->post('/workspace/1/catalog', ['sku' => '2', 'name' => 'Full', 'stock' => '999999999999.999']);
        $this->post('/workspace/1/catalog', ['sku' => '3', 'name' => 'Service']);
        $this->actingAs($two)->post('/workspace/2/catalog', ['sku' => '1', 'name' => 'Other product', 'stock' => 2]);
        $this->actingAs($one)->get('/workspace/1/inventory?filter=low')->assertSee('First product')->assertDontSee('Other product');
        $url = '/workspace/1/receipts';
        foreach ([[1 => 1, 2 => 1], [1 => 1, 3 => 1], [1 => 1, 4 => 1], [1 => '0.0001'], [1 => 0], [1 => -1], ['1x' => 2]] as $lines) {
            $this->post($url, $this->delivery($lines))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('stock_receipts', 0);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_milli' => 4000]);
        $this->assertDatabaseCount('stock_movements', 3);
        $worker = User::factory()->create();
        $member = new Membership;
        $member->role = 'employee';
        $member->user_id = $worker->id;
        $member->tenant_id = 1;
        $member->permissions = ['viewProducts'];
        $member->save();
        $this->actingAs($worker)->get($url)->assertForbidden();
        $this->post($url, $this->delivery([1 => 1]))->assertForbidden();
        $member->permissions = ['receiveStock'];
        $member->save();
        $this->get("$url/new")->assertOk();
        $this->post('/workspace/1/inventory/opening', [])->assertForbidden();
        $this->patch('/workspace/1/catalog/1', ['stock' => 100])->assertForbidden();
        $incoming = $this->delivery([1 => 1]);
        $response = $this->post($url, $incoming)->assertSessionHasNoErrors();
        $receipt = DB::table('stock_receipts')->where('tenant_id', 1)->where('request_key', $incoming['request_key'])->sole();
        $this->assertSame($worker->id, $receipt->user_id);
        $this->assertDatabaseHas('products', ['id' => 1, 'stock_milli' => 5000]);
        $response->assertRedirect("$url/$receipt->id");
        $this->actingAs($two)->get("/workspace/2/receipts/$receipt->id")->assertNotFound();
        $this->get('/workspace/2/receipts')->assertDontSee('SL-009');
        $this->get('/workspace/2/receipts/new?item=1')->assertNotFound();
        $this->getJson('/workspace/2/receipts/new?q=First')->assertJsonCount(0, 'items');
        $this->post('/workspace/2/receipts', $this->delivery([4 => 1]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('stock_receipts', 2);
        $this->actingAs($worker)->get('/workspace/2/inventory')->assertNotFound();
    }
}
