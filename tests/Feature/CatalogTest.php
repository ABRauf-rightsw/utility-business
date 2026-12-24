<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    private function owner($role = 'owner')
    {
        $user = User::factory()->create();
        $tenant = DB::table('tenants')->insertGetId(['name' => 'Store', 'industry' => 'Retail', 'city' => 'Karachi', 'phone' => '0123456789', 'status' => 'active', 'expires_at' => now()->addDays(4)]);
        DB::table('memberships')->insert(['tenant_id' => $tenant, 'user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    public function test_custom_fields_and_images_are_scoped()
    {
        Storage::fake('local');
        $first = $this->owner();
        $second = $this->owner();
        $this->actingAs($first)->get('/workspace/1/catalog')->assertOk();
        $this->post('/workspace/1/fields', ['label' => 'Expiry', 'type' => 'date', 'required' => 1])->assertRedirect();
        $data = ['name' => 'Private item', 'sku' => '007', 'tenant_id' => 2];
        $this->post('/workspace/1/catalog', $data)->assertSessionHasErrors('fields.f1');
        $this->post('/workspace/1/catalog', $data + ['fields' => ['f1' => 'no']])->assertSessionHasErrors('fields.f1');
        $this->post('/workspace/1/catalog', $data + ['fields' => ['f1' => '2028-01-01'], 'image' => UploadedFile::fake()->image('item.jpg', 2000, 1000)])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', ['tenant_id' => 1, 'sku' => '007']);
        $this->get('/workspace/1/catalog')->assertOk()->assertSee('2028-01-01');
        $this->patch('/workspace/1/fields/1')->assertRedirect();
        $this->get('/workspace/1/catalog')->assertDontSee('2028-01-01');
        $this->assertStringContainsString('2028-01-01', DB::table('products')->value('attributes'));
        $path = DB::table('attachments')->where('kind', 'image')->value('path');
        $image = Storage::disk('local')->get($path);
        $this->assertSame([1200, 600, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($image), 0, 3));
        $this->assertLessThanOrEqual(245760, strlen($image));
        $this->get('/workspace/1/products/1/image')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->post('/workspace/1/catalog', $data + ['fields' => ['f1' => '2028-01-01'], 'image' => UploadedFile::fake()->image('repeat.png')])->assertSessionHasErrors('sku');
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->actingAs($second)->get('/workspace/2/catalog')->assertDontSee('Expiry')->assertDontSee('Private item');
        $this->patch('/workspace/2/fields/1')->assertNotFound();
        $this->get('/workspace/2/products/1/image')->assertNotFound();
        $this->post('/workspace/2/catalog', $data + ['fields' => ['f1' => '2028-01-01']])->assertSessionHasErrors('fields');
        $this->post('/workspace/2/catalog', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('products', 2);
        $this->actingAs($this->owner('employee'))->get('/workspace/3/catalog')->assertForbidden();
    }

    public function test_logo_validation_replacement_and_access()
    {
        Storage::fake('local');
        $data = ['name' => 'Company', 'city' => 'Lahore'];
        $this->actingAs($this->owner())->patch('/workspace/1', $data + ['logo' => UploadedFile::fake()->createWithContent('bad.jpg', 'not an image')])->assertSessionHasErrors('logo');
        $this->patch('/workspace/1', $data + ['logo' => UploadedFile::fake()->image('logo.png', 900, 750)])->assertSessionHasNoErrors();
        $this->get('/workspace/1/logo')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $path = DB::table('attachments')->where('kind', 'logo')->value('path');
        $this->assertSame(400, getimagesizefromstring(Storage::disk('local')->get($path))[0]);
        $this->patch('/workspace/1', $data + ['logo' => UploadedFile::fake()->image('replacement.jpg')])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($path);
        $this->actingAs($this->owner())->get('/workspace/1/logo')->assertNotFound();
    }

    public function test_super_only_publication_and_cover()
    {
        Storage::fake('local');
        $admin = User::factory()->create(['platform_role' => 'super']);
        $reader = User::factory()->create(['platform_role' => 'reviewer']);
        $data = ['title' => 'Guide', 'category' => 'Retail', 'body' => '<script>alert(1)</script>'];
        $this->actingAs($reader)->post('/platform/posts/new', $data)->assertForbidden();
        $this->actingAs($admin)->get('/platform/posts/new')->assertOk();
        $this->post('/platform/posts/new', $data + ['mode' => 'draft', 'cover' => UploadedFile::fake()->image('cover.png')])->assertRedirect('/platform/posts');
        $post = Post::sole();
        $url = '/blog/'.$post->slug;
        $this->get('/platform/posts')->assertSee('Guide');
        $this->get('/platform/posts/'.$post->id)->assertOk();
        $this->actingAs($reader)->get($url)->assertNotFound();
        $this->get($url.'/cover')->assertNotFound();
        $this->actingAs($admin)->post('/platform/posts/'.$post->id, $data + ['mode' => 'publish'])->assertRedirect();
        $this->actingAs($reader)->get('/blog')->assertSee('Guide');
        $this->get($url)->assertOk()->assertSee('&lt;script&gt;', false);
        $this->get($url.'/cover')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/sitemap.xml')->assertSee($url);
        $this->actingAs($admin)->post('/platform/posts/'.$post->id, $data + ['mode' => 'draft'])->assertRedirect();
        $this->actingAs($reader)->get($url.'/cover')->assertNotFound();
    }
}
