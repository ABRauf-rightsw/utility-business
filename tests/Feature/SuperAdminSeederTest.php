<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class SuperAdminSeederTest extends TestCase
{
    public function test_local_seed_is_idempotent_and_allows_only_platform_access()
    {
        $password = Str::random(24);
        config(['business.local_market' => true, 'business.local_admin_password' => $password]);
        $this->seed(SuperAdminSeeder::class);
        config(['business.local_admin_password' => Str::random(24)]);
        $this->seed(SuperAdminSeeder::class);
        $user = User::whereEmail(SuperAdminSeeder::EMAIL)->sole();
        $this->assertSame('super', $user->platform_role);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertDatabaseCount('memberships', 0);
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/platform');
        $this->get('/platform')->assertOk();
        $this->get('/platform/posts')->assertOk();
        $this->get('/workspace/1')->assertNotFound();
    }

    public function test_existing_identity_is_never_promoted_and_local_mode_is_required()
    {
        config(['business.local_market' => false]);
        try {
            app(SuperAdminSeeder::class)->run();
            $this->fail('Seeder should refuse non-local use.');
        } catch (LogicException) {
            $this->assertDatabaseCount('users', 0);
        }
        config(['business.local_market' => true, 'business.local_admin_password' => Str::random(24)]);
        $owner = User::factory()->create(['email' => SuperAdminSeeder::EMAIL]);
        try {
            app(SuperAdminSeeder::class)->run();
            $this->fail('Expected collision.');
        } catch (LogicException) {
            $this->assertNull($owner->fresh()->platform_role);
            $this->assertSame($owner->password, $owner->fresh()->password);
        }
    }
}
