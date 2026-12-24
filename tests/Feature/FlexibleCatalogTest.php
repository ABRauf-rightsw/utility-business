<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\ProductField;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CatalogSchema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class FlexibleCatalogTest extends TestCase
{
    private function business(string $industry)
    {
        $owner = User::factory()->create();
        $tenant = new Tenant;
        $tenant->name = $industry.' test';
        $tenant->industry = $industry;
        $tenant->phone = '00000000000';
        $tenant->city = 'Lahore';
        $tenant->status = 'active';
        $tenant->expires_at = now()->addMonth();
        $tenant->save();
        $member = new Membership;
        $member->tenant_id = $tenant->id;
        $member->user_id = $owner->id;
        $member->role = 'owner';
        $member->save();
        app(CatalogSchema::class)->provision($tenant);

        return [$owner, '/workspace/'.$tenant->id, $tenant];
    }

    public function test_independent_templates_and_custom_layouts()
    {
        [$a,$one,$t] = $this->business('Pharmacy');
        [$b,$two] = $this->business('Grocery');
        [$c,$three] = $this->business('Pharmacy');
        $this->actingAs($a)->get("$one/catalog")->assertOk()->assertSee('Expiry date')->assertDontSee('Minimum stock');
        $this->patch("$one/settings", ['name' => 'Article name', 'sku' => 'Part code', 'title' => 'Care supplies'])->assertSessionHasNoErrors();
        $page = $this->get("$one/catalog")->assertSee('Care supplies')->assertDontSee('type="file"', false);
        $form = Str::betweenFirst($page->getContent(), 'id="new"', '</form>');
        $this->assertStringContainsString('name="name"', $form);
        $this->assertStringNotContainsString('name="sku"', $form);
        $this->post("$one/catalog", ['name' => 'Trial', 'fields' => ['f1' => '32.50']])->assertSessionHasNoErrors();
        $this->assertNotEmpty(DB::table('products')->value('sku'));
        $this->actingAs($b)->get("$two/catalog")->assertSee('Minimum stock')->assertDontSee('Expiry date');
        $this->actingAs($c)->get("$three/catalog")->assertDontSee('Care supplies')->assertSee('Expiry date');
        $this->patch("$one/settings", ['title' => 'Forged'])->assertNotFound();
    }

    public function test_archive_restore_rename_and_preserve_values_on_edit()
    {
        [$owner,$url,$tenant] = $this->business('Custom');
        $this->actingAs($owner);
        $this->post("$url/catalog", ['name' => 'Item', 'sku' => 'A1', 'fields' => ['f1' => '150.25', 'f2' => 'Keep me']])->assertSessionHasNoErrors();
        $this->patch("$url/fields/2", ['action' => 'save', 'label' => 'Reference number', 'position' => 1, 'type' => 'text', 'required' => 1])->assertSessionHasNoErrors();
        $this->get("$url/catalog")->assertSeeInOrder(['Reference number', 'Price (PKR)']);
        $this->patch("$url/fields/2", ['action' => 'archive'])->assertSessionHasNoErrors();
        $this->get("$url/catalog")->assertDontSee('Keep me');
        $this->get("$url/catalog/1/edit")->assertOk()->assertDontSee('Keep me');
        $this->patch("$url/catalog/1", ['name' => 'Item 2', 'sku' => 'A1', 'fields' => ['f1' => '205.15']])->assertSessionHasNoErrors();
        $this->patch("$url/fields/2", ['action' => 'restore'])->assertSessionHasNoErrors();
        $this->get("$url/catalog")->assertSee('Keep me')->assertSee('205.15')->assertSee('Item 2');
        $this->post("$url/fields", ['type' => 'text', 'label' => 'Duplicate', 'version' => 1])->assertSessionHasErrors('version');
        $this->assertDatabaseCount('catalog_versions', 4);
        [$other,$two] = $this->business('Custom');
        $this->actingAs($other)->get("$two/catalog/1/edit")->assertNotFound();
        $this->patch("$two/catalog/1", ['name' => 'Other'])->assertNotFound();
        $this->assertDatabaseHas('products', ['name' => 'Item 2']);
    }

    public function test_custom_options_and_types_are_enforced()
    {
        [$owner,$url] = $this->business('Custom');
        $this->actingAs($owner);
        $this->post("$url/fields", ['type' => 'select', 'label' => 'Season', 'choices' => 'Summer, Winter', 'required' => 1])->assertSessionHasNoErrors();
        $this->post("$url/catalog", ['name' => 'A', 'sku' => '001', 'fields' => ['f1' => '22.999', 'f4' => 'Other']])->assertSessionHasErrors(['fields.f1', 'fields.f4']);
        $this->post("$url/catalog", ['name' => 'B', 'sku' => '001', 'fields' => ['f1' => '22.99', 'f4' => 'Winter']])->assertSessionHasNoErrors();
        $this->post("$url/fields", ['label' => 'Invalid', 'type' => 'php'])->assertSessionHasErrors('type');
        $this->post("$url/fields", ['label' => 'Season', 'type' => 'text'])->assertSessionHasErrors('label');
        $this->assertDatabaseCount('products', 1);
    }

    public function test_all_catalog_types_reject_bad_values_and_accept_valid_ones(): void
    {
        $cases = [
            'text' => ['Text', str_repeat('x', 256)],
            'textarea' => ['Long notes', str_repeat('x', 3001)],
            'number' => ['15.375', '5kg'],
            'integer' => ['12', '12.5'],
            'money' => ['129.50', '1.234'],
            'email' => ['owner@market.test', 'no-address'],
            'date' => ['2028-02-29', '2027-02-29'],
            'time' => ['18:45', '24:61'],
            'url' => ['https://shop.example.org', 'not a link'],
            'phone' => ['+92 300 0000000', 'XYZ'],
            'select' => ['Large', 'Unknown'],
            'boolean' => ['No', 'Sometimes'],
            'color' => ['#ee1177', 'ee1177'],
        ];
        $this->assertSame(array_keys(ProductField::TYPES), array_keys($cases));
        foreach ($cases as $type => [$valid, $invalid]) {
            $field = new ProductField;
            $field->type = $type;
            $field->choices = ['Large', 'Small'];
            $field->required = true;
            $rules = ['field' => $field->rules()];
            $this->assertTrue(validator(['field' => $valid], $rules)->passes(), $type);
            $this->assertTrue(validator(['field' => $invalid], $rules)->fails(), $type);
            $this->assertTrue(validator([], $rules)->fails(), $type);
        }
    }

    public function test_one_owner_can_switch_catalogs_without_mixing_fields(): void
    {
        [$owner, $one] = $this->business('Pharmacy');
        [, $two, $second] = $this->business('Grocery');
        $membership = new Membership;
        $membership->tenant_id = $second->id;
        $membership->user_id = $owner->id;
        $membership->role = 'owner';
        $membership->save();
        $this->actingAs($owner)->get('/dashboard')->assertSee('Pharmacy test')->assertSee('Grocery test');
        $this->get("$one/catalog")->assertSee('Pack size')->assertDontSee('Minimum stock');
        $this->get("$two/catalog")->assertSee('Minimum stock')->assertDontSee('Pack size');
        $this->post("$two/catalog", ['name' => 'Rice', 'sku' => 'R1', 'fields' => ['f6' => '200', 'f2' => 'Foreign value']])->assertSessionHasErrors('fields');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_local_account_mode_denies_remote_access()
    {
        config(['business.local_market' => true]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])->get('/login')->assertForbidden();
    }
}
