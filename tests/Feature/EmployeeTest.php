<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmployeeTest extends TestCase
{
    private function owner()
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'Shop '.$user->id, 'city' => 'Multan', 'phone' => '00000000000', 'industry' => 'Retail', 'status' => 'active', 'expires_at' => now()->addMonth()]);
        DB::table('memberships')->insert(['user_id' => $user->id, 'tenant_id' => $tenant, 'role' => 'owner']);

        return $user;
    }

    private function employee(array $grants)
    {
        $password = Str::random(22);

        return ['name' => 'Test cashier', 'email' => 'cashier@example.test', 'password' => $password, 'password_confirmation' => $password, 'enabled' => 1, 'permissions' => $grants];
    }

    public function test_owner_provisions_invoice_only_login_and_revokes_access()
    {
        $owner = $this->owner();
        $other = $this->owner();
        $data = $this->employee(['issueInvoices']);
        $url = '/workspace/1';
        $this->flushSession();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Daily sales')->assertDontSee('Trading name')->assertDontSee('Recent activity');
        $this->get("$url/profile")->assertOk()->assertSee('Trading name');
        $this->get("$url/employees/new")->assertOk()->assertSee('Assign password');
        $this->post("$url/catalog", ['name' => 'Rice', 'stock' => '10', 'sku' => 'R1'])->assertSessionHasNoErrors();
        $this->post("$url/employees", $data)->assertRedirect("$url/employees");
        $cashier = User::whereEmail($data['email'])->firstOrFail();
        $this->assertTrue(Hash::check($data['password'], $cashier->password));
        $this->assertNull($cashier->platform_role);
        $member = Membership::whereUserId($cashier->id)->firstOrFail();
        $this->assertSame('employee', $member->role);
        $this->get("$url/employees")->assertSee($cashier->email)->assertDontSee($data['password']);
        $this->get("$url/employees/$member->id/edit")->assertOk()->assertSee('Save access');
        $this->get("$url/activity")->assertSee('Created employee Test cashier')->assertDontSee($data['password']);
        $this->actingAs($other)->get('/workspace/2/employees')->assertDontSee($cashier->email);
        $this->patch("/workspace/2/employees/$member->id", ['enabled' => 0])->assertNotFound();
        $this->get("/workspace/2/employees/$member->id/edit")->assertNotFound();
        $this->post('/logout');
        $this->post('/login', ['email' => $data['email'], 'password' => $data['password']])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Shop 1')->assertDontSee('Shop 2');
        $this->get($url)->assertOk()->assertDontSee('Daily sales')->assertSee('New invoice');
        foreach (['employees', 'profile', 'activity', 'sales', 'catalog', 'catalog/1/edit', 'catalog/1/stock'] as $path) {
            $this->get("$url/$path")->assertForbidden();
        }
        $this->post("$url/employees", $data)->assertForbidden();
        $this->patch("$url/profile", ['name' => 'Forged'])->assertForbidden();
        $this->patch("$url/catalog/1", ['name' => 'Forged'])->assertForbidden();
        $this->delete("$url/catalog/1")->assertForbidden();
        $this->post("$url/fields", ['type' => 'text', 'label' => 'Color'])->assertForbidden();
        $this->getJson('/workspace/2/invoices/new')->assertForbidden();
        $this->getJson("$url/invoices/new")->assertJsonPath('results.0.name', 'Rice');
        $payload = ['request_key' => (string) Str::uuid(), 'customer' => 'Walk in', 'items' => [['description' => 'New item', 'quantity' => 2, 'price' => '2']]];
        $this->post("$url/invoices", $payload)->assertSessionHasErrors('items.0.description');
        $this->assertDatabaseCount('products', 1);
        $payload['items'][0]['product_id'] = 1;
        $this->post("$url/invoices", $payload)->assertRedirect("$url/invoices/1");
        $this->assertDatabaseHas('invoices', ['user_id' => $cashier->id]);
        $this->assertDatabaseHas('products', ['stock_milli' => 8000, 'name' => 'Rice']);
        $this->get("$url/invoices/1")->assertOk();
        $this->flushSession();
        $this->actingAs($owner)->patch("$url/employees/$member->id", ['enabled' => 1, 'permissions' => ['viewProducts', 'viewInvoices']])->assertRedirect("$url/employees");
        $this->flushSession();
        $this->actingAs($cashier)->get("$url/invoices")->assertOk()->assertDontSee('New invoice');
        $this->get("$url/invoices/new")->assertForbidden();
        $this->get("$url/catalog")->assertOk()->assertSee('Rice')->assertDontSee('Add item')->assertDontSee('Manage fields')->assertDontSee('Save item');
        $this->flushSession();
        $this->actingAs($owner)->patch("$url/employees/$member->id", ['enabled' => 0])->assertRedirect("$url/employees");
        $this->flushSession();
        $this->actingAs($cashier)->getJson("$url/catalog")->assertForbidden();
    }

    public function test_grants_are_scoped_and_do_not_modify_existing_identities()
    {
        $a = $this->owner();
        $b = $this->owner();
        $data = $this->employee(['updateProducts', 'viewSales', 'viewActivity']);
        $url = '/workspace/1';
        $this->actingAs($a)->post("$url/employees", $data + ['role' => 'owner', 'tenant_id' => 2, 'platform_role' => 'super'])->assertSessionHasErrors(['role', 'tenant_id', 'platform_role']);
        $this->post("$url/employees", array_replace($data, ['email' => $b->email]))->assertSessionHasErrors('email');
        $this->post("$url/employees", array_replace($data, ['permissions' => ['manage']]))->assertSessionHasErrors('permissions.0');
        $this->assertDatabaseCount('users', 2);
        $this->post("$url/employees", $data)->assertSessionHasNoErrors();
        $this->patch("$url/employees/1", ['enabled' => 0])->assertNotFound();
        $this->post("$url/catalog", ['name' => 'Original', 'sku' => 'A1']);
        $employee = User::whereEmail($data['email'])->firstOrFail();
        $member = new Membership;
        $member->tenant_id = 2;
        $member->user_id = $employee->id;
        $member->role = 'employee';
        $member->owner_provisioned = true;
        $member->permissions = ['viewInvoices'];
        $member->save();
        $this->flushSession();
        $this->actingAs($employee)->get("$url/sales")->assertOk();
        $this->get("$url/activity")->assertOk();
        $this->get("$url/catalog/1/edit")->assertOk()->assertSee('Save item')->assertDontSee('Delete item');
        $this->patch("$url/catalog/1", ['name' => 'Changed', 'sku' => 'A1'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['name' => 'Changed', 'tenant_id' => 1]);
        $this->post("$url/catalog", ['name' => 'Extra'])->assertForbidden();
        $this->delete("$url/catalog/1")->assertForbidden();
        $this->get("$url/invoices")->assertForbidden();
        $this->get('/workspace/2/invoices')->assertOk();
        foreach (['catalog', 'sales', 'profile', 'employees', 'activity'] as $path) {
            $this->get('/workspace/2/'.$path)->assertForbidden();
        }
        $this->patch('/workspace/2/catalog/1', ['name' => 'Denied'])->assertForbidden();
    }
}
