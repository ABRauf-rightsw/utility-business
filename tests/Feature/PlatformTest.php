<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    private function owner(string $status = 'active', string $role = 'owner'): User
    {
        $user = User::factory()->create();
        $id = DB::table('tenants')->insertGetId(['name' => 'Workspace '.$user->id, 'phone' => '123456789', 'city' => 'Lahore', 'industry' => 'Retail', 'status' => $status, 'expires_at' => $status === 'active' ? now()->addDay() : null]);
        DB::table('memberships')->insert(['user_id' => $user->id, 'tenant_id' => $id, 'role' => $role]);

        return $user;
    }

    private function admin(string $role = 'super'): User
    {
        return User::factory()->create(['platform_role' => $role]);
    }

    public function test_registration_and_verification(): void
    {
        Notification::fake();
        $data = ['name' => 'Amina', 'email' => 'amina@example.org', 'password' => 'test-pass-123', 'password_confirmation' => 'test-pass-123', 'business' => 'Books', 'city' => 'Lahore', 'industry' => 'Retail', 'phone' => '03001234567', 'platform_role' => 'super', 'status' => 'active'];
        $this->post('/register', $data)->assertRedirect('/verify-email');
        $user = User::firstOrFail();
        $this->assertNull($user->platform_role);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get('/dashboard')->assertRedirect('/verify-email');
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(5), ['id' => $user->id, 'hash' => sha1($user->email)]))->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk()->assertSee('Awaiting');
        $this->get('/workspace/1')->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['email' => $data['email'], 'password' => 'wrong'])->assertSessionHasErrors();
        $this->post('/login', $data)->assertRedirect('/dashboard');
    }

    public function test_isolation_and_profile_history(): void
    {
        $first = $this->owner();
        $second = $this->owner();
        $this->actingAs($first)->get('/dashboard')->assertDontSee('Workspace 2');
        $this->get('/workspace/2')->assertNotFound();
        $data = ['name' => 'Private Shop', 'city' => 'Karachi', 'tenant_id' => 2];
        $this->patch('/workspace/2', $data)->assertNotFound();
        $this->patch('/workspace/1', $data)->assertRedirect();
        $this->assertDatabaseHas('activities', ['tenant_id' => 1]);
        $this->get('/workspace/1')->assertOk()->assertSee('Private Shop')->assertDontSee('Updated business');
        $this->get('/workspace/1/activity')->assertOk()->assertSee('Updated business');
        $this->actingAs($second)->get('/workspace/2/activity')->assertOk()->assertDontSee('Updated business');
        $this->get('/platform')->assertForbidden();
        $this->expectException(\LogicException::class);
        Activity::count();
    }

    public function test_staff_and_admin_cannot_modify_a_business(): void
    {
        $user = $this->owner('active', 'employee');
        $this->actingAs($user)->get('/workspace/1')->assertDontSee('Save changes');
        $this->patch('/workspace/1', ['name' => 'New', 'city' => 'City'])->assertForbidden();
        $this->actingAs($this->admin())->get('/workspace/1')->assertNotFound();
    }

    public function test_review_is_once_and_expiry_and_suspension_immediate(): void
    {
        $owner = $this->owner('pending');
        $admin = $this->admin('reviewer');
        $this->actingAs($admin)->get('/platform')->assertOk();
        $this->get('/platform/pages/home')->assertForbidden();
        $this->post('/platform/review/1', ['decision' => 'active'])->assertRedirect();
        $this->post('/platform/review/1', ['decision' => 'active'])->assertConflict();
        $this->assertDatabaseCount('activities', 1);
        $this->actingAs($owner)->get('/workspace/1')->assertOk();
        $this->actingAs($admin)->post('/platform/review/1', ['decision' => 'suspended'])->assertRedirect();
        $this->actingAs($owner)->get('/workspace/1')->assertForbidden();
        $this->actingAs($admin)->post('/platform/review/1', ['decision' => 'active'])->assertRedirect();
        $this->actingAs($owner)->get('/workspace/1')->assertOk();
        $this->travel(15)->days();
        $this->get('/workspace/1')->assertForbidden();
    }

    public function test_pages_and_publishing(): void
    {
        $this->seed();
        foreach (DB::table('pages')->pluck('slug') as $slug) {
            $this->get($slug === 'home' ? '/' : (str_ends_with($slug, '-software') ? '/business/' : '/').$slug)->assertOk();
        }
        foreach (['/register', '/login', '/forgot-password'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->actingAs($this->admin())->get('/platform/pages/about')->assertOk();
        $this->post('/platform/pages/about', ['body' => 'Unpublished', 'mode' => 'draft'])->assertRedirect();
        $this->get('/about')->assertDontSee('Unpublished');
        $this->post('/platform/pages/about', ['body' => '<script>alert(1)</script>', 'mode' => 'publish'])->assertRedirect();
        $this->get('/about')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert', false);
    }
}
