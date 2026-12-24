<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PublicTest extends TestCase
{
    public function test_inquiry_privacy_and_sitemap(): void
    {
        $this->seed();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/business/retail-pos-software')->assertDontSee('/platform');
        $this->post('/contact', ['email' => 'test@example.org', 'message' => 'Private question'])->assertRedirect('/contact');
        $this->assertNotSame('Private question', DB::table('inquiries')->value('message'));
        $this->actingAs(User::factory()->create(['platform_role' => 'reviewer']))->get('/platform/inbox')->assertForbidden();
        $this->actingAs(User::factory()->create(['platform_role' => 'super']))->get('/platform/inbox')->assertOk()->assertSee('Private question');
    }

    public function test_password_reset_token_is_single_use(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);
        $data = ['token' => $token, 'email' => $user->email, 'password' => 'replacement-123', 'password_confirmation' => 'replacement-123'];
        $this->get('/reset-password/'.$token)->assertOk();
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
        $this->post('/login', $data)->assertRedirect('/dashboard');
    }
}
