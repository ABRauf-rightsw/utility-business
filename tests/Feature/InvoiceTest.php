<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    private function account($role = 'owner')
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'A One', 'city' => 'Karachi', 'phone' => '00000000000', 'industry' => 'Retail', 'status' => 'active', 'expires_at' => now()->addDay()]);
        DB::table('memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    public function test_branded_invoice_replay_history_and_private_media()
    {
        Storage::fake('local');
        $first = $this->account();
        $this->actingAs($first)->patch('/workspace/1', ['name' => 'Original brand', 'phone' => '03001234567', 'address' => 'Sample road', 'city' => 'Multan', 'contact_email' => 'shop@example.org', 'invoice_footer' => 'Returns by arrangement', 'logo' => UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
        $this->post('/workspace/1/catalog', ['name' => 'Bag', 'sku' => '001'])->assertSessionHasNoErrors();
        $this->get('/workspace/1/invoices/new')->assertOk()->assertSee('Original brand')->assertSee('Bag');
        $payload = ['customer' => 'Buyer', 'request_key' => (string) Str::uuid(), 'items' => [['product_id' => 1, 'price' => '33.33', 'quantity' => 3], ['description' => 'Packing', 'price' => '0.01', 'quantity' => 1]], 'total_minor' => 1, 'business_name' => 'Forged'];
        $this->post('/workspace/1/invoices', $payload)->assertRedirect('/workspace/1/invoices/1');
        $this->post('/workspace/1/invoices', $payload)->assertRedirect('/workspace/1/invoices/1');
        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseCount('invoice_items', 2);
        $this->assertDatabaseHas('invoices', ['logo_attachment_id' => 1, 'business_name' => 'Original brand', 'total_minor' => 10000, 'number' => 'INV-000001']);
        $original = DB::table('attachments')->value('path');
        $this->patch('/workspace/1', ['name' => 'Next brand', 'city' => 'Lahore', 'logo' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        $this->patch('/workspace/1/catalog/1', ['name' => 'New bag', 'sku' => '002'])->assertSessionHasNoErrors();
        Storage::disk('local')->assertExists($original);
        $this->assertDatabaseCount('attachments', 2);
        $this->assertDatabaseHas('attachments', ['id' => 1, 'active' => null]);
        $this->get('/workspace/1/invoices')->assertOk()->assertSee('INV-000001');
        $this->get('/workspace/1/invoices/1')->assertOk()->assertSee('Original brand')->assertSee('Multan')->assertSee('Sample road')->assertSee('shop@example.org')->assertSee('Returns by arrangement')->assertSee('Bag')->assertDontSee('New bag')->assertDontSee('Next brand')->assertSee('100.00');
        $this->get('/workspace/1/invoices/1/logo')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $payload['request_key'] = (string) Str::uuid();
        $this->post('/workspace/1/invoices', $payload)->assertRedirect('/workspace/1/invoices/2');
        $this->assertDatabaseHas('invoices', ['business_name' => 'Next brand', 'logo_attachment_id' => 2, 'number' => 'INV-000002']);
        $this->actingAs($this->account())->get('/workspace/2/invoices/1')->assertNotFound();
        $this->get('/workspace/2/invoices/1/logo')->assertNotFound();
        $this->post('/workspace/2/invoices', $payload)->assertSessionHasErrors('items.0.product_id');
        $this->assertDatabaseCount('invoices', 2);
        $this->actingAs($this->account('employee'))->get('/workspace/3/invoices')->assertForbidden();
    }

    public function test_validation_no_logo_and_numbering()
    {
        $payload = ['customer' => 'Buyer', 'request_key' => (string) Str::uuid(), 'items' => [['description' => 'Test', 'price' => '0.001', 'quantity' => 0]]];
        $this->actingAs($this->account())->post('/workspace/1/invoices', $payload)->assertSessionHasErrors(['items.0.price', 'items.0.quantity']);
        $this->assertDatabaseCount('invoices', 0);
        $payload['items'] = [['price' => '19.90', 'quantity' => 2, 'description' => 'Local delivery']];
        $this->post('/workspace/1/invoices', $payload)->assertRedirect('/workspace/1/invoices/1');
        $this->get('/workspace/1/invoices/1')->assertOk()->assertSee('39.80')->assertSee('A One');
        $this->get('/workspace/1/invoices/1/logo')->assertNotFound();
        $this->actingAs($this->account())->post('/workspace/2/invoices', $payload)->assertRedirect('/workspace/2/invoices/2');
        $this->assertDatabaseHas('invoices', ['number' => 'INV-000001', 'tenant_id' => 2]);
    }
}
