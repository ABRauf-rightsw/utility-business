<?php

namespace Tests\Feature;

use App\Models\PaymentAccount;
use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerAccess;
use App\TenantContext;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    private function asUser(User $user): void
    {
        $this->flushSession();
        $this->actingAs($user);
    }

    private function business(string $status = 'active'): User
    {
        $user = User::factory()->create();
        $id = DB::table('tenants')->insertGetId(['name' => 'Shop '.$user->id, 'phone' => '123456789', 'city' => 'Lahore', 'industry' => 'Retail', 'status' => $status, 'expires_at' => $status === 'active' ? now()->addDays(2) : null]);
        DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $user->id, 'role' => 'owner']);

        return $user;
    }

    private function setupAccounts(): User
    {
        $admin = User::factory()->create(['platform_role' => 'super']);
        $this->asUser($admin);
        $this->get('/platform/payment-accounts')->assertOk()->assertSee('EasyPaisa')->assertSee('JazzCash')->assertSee('Meezan Bank');
        foreach (PaymentAccount::all() as $account) {
            $this->post('/platform/payment-accounts/'.$account->id, ['title' => 'Simulation only', 'number' => '0000000000'.$account->id, 'active' => 1])->assertSessionHasNoErrors();
        }

        return $admin;
    }

    private function transfer(int $months = 1): array
    {
        return ['plan' => SubscriptionPlan::whereMonths($months)->firstOrFail()->option(), 'account' => PaymentAccount::firstOrFail()->option(), 'paid_on' => now('Asia/Karachi')->toDateString(), 'reference' => 'TEST-2345'];
    }

    private function change(int $id, string $option): array
    {
        $page = $this->get('/platform/access/'.$id)->assertOk();

        return ['version' => $page->viewData('version'), 'access' => $option, 'reason' => 'Support adjustment', 'confirm' => 1];
    }

    public function test_admin_resets_expired_access_and_assigns_a_plan_without_recording_a_transfer(): void
    {
        $this->freezeSecond();
        $owner = $this->business();
        $other = $this->business();
        $this->travel(3)->days();
        $admin = User::factory()->create(['platform_role' => 'super']);
        $this->asUser($admin);
        $this->get('/platform?search='.urlencode($owner->email))->assertOk()->assertSee('/platform/access/1')->assertDontSee('/platform/access/2');
        $reset = $this->change(1, 'trial');
        $this->post('/platform/access/1', $reset + ['user_id' => $other->id, 'tenant_id' => 2])->assertSessionHasNoErrors();
        $this->assertTrue(Tenant::find(1)->expires_at->eq(now()->addDays(14)));
        $this->assertFalse(Tenant::find(2)->available());
        $this->assertDatabaseHas('access_grants', ['tenant_id' => 1, 'user_id' => $admin->id, 'subscription_plan_id' => null]);
        $this->post('/platform/access/1', $reset)->assertSessionHasErrors('access');
        $plan = SubscriptionPlan::whereMonths(6)->firstOrFail();
        $grant = $this->change(2, $plan->option());
        $this->post('/platform/access/2', $grant)->assertSessionHasNoErrors();
        $this->assertTrue(Tenant::find(2)->expires_at->eq(now('Asia/Karachi')->addMonthsNoOverflow(6)));
        $this->post('/platform/access/2', $grant)->assertSessionHasErrors('access');
        $this->post('/platform/access/2', $this->change(2, 'trial'))->assertSessionHasErrors('access');
        $this->assertDatabaseCount('subscription_requests', 0);
        $this->assertDatabaseCount('access_grants', 2);
        $this->assertDatabaseHas('activities', ['tenant_id' => 2, 'user_id' => $admin->id]);
        $this->asUser($owner);
        $this->get('/workspace/1')->assertOk();
        $this->get('/workspace/1/subscription')->assertSee('14-day trial reset')->assertDontSee('Support adjustment');
        $this->asUser($other);
        $this->get('/workspace/2/subscription')->assertSee('Access granted by admin')->assertDontSee('14-day trial reset');
        $this->get('/workspace/1/subscription')->assertNotFound();
    }

    public function test_only_super_admin_can_grant_current_plans_to_approved_unrelated_businesses(): void
    {
        $owner = $this->business();
        $this->business('pending');
        $this->business('suspended');
        $path = '/platform/access/1';
        foreach ([$owner, User::factory()->create(['platform_role' => 'reviewer'])] as $user) {
            $this->asUser($user);
            $this->get($path)->assertForbidden();
            $this->post($path, [])->assertForbidden();
        }
        $this->asUser(User::factory()->create(['platform_role' => 'super']));
        $plan = SubscriptionPlan::firstOrFail();
        $grant = $this->change(1, $plan->option());
        $this->post($path, ['confirm' => 0] + $grant)->assertSessionHasErrors('confirm');
        $this->post($path, ['reason' => ''] + $grant)->assertSessionHasErrors('reason');
        $plan->active = false;
        $plan->save();
        $this->post($path, $grant)->assertSessionHasErrors('access');
        foreach ([2, 3] as $id) {
            $this->post('/platform/access/'.$id, $grant)->assertConflict();
        }
        $owner->platform_role = 'super';
        $owner->save();
        $this->asUser($owner);
        $this->post($path, $grant)->assertForbidden();
        $this->assertDatabaseCount('access_grants', 0);
    }

    public function test_access_terms_follow_their_dates_and_preserve_verified_transfers(): void
    {
        $this->freezeSecond();
        $owner = $this->business();
        $admin = $this->setupAccounts();
        $this->asUser($owner);
        $this->post('/workspace/1/subscription', $this->transfer())->assertSessionHasNoErrors();
        $this->asUser($admin);
        $path = '/platform/access/1';
        $this->post($path, $this->change(1, 'trial'))->assertSessionHasErrors('access');
        $this->post('/platform/subscriptions/1', ['decision' => 'approved', 'confirmed' => 1, 'amount' => '1000'])->assertSessionHasNoErrors();
        $prior = Tenant::find(1)->expires_at;
        $plan = SubscriptionPlan::whereMonths(12)->firstOrFail();
        $plan->ledger_access = ['exports' => false];
        $plan->save();
        $this->post($path, $this->change(1, $plan->option()))->assertSessionHasNoErrors();
        $this->assertTrue(Tenant::find(1)->expires_at->eq($prior->timezone('Asia/Karachi')->addMonthsNoOverflow(12)));
        $this->assertDatabaseHas('subscription_requests', ['status' => 'approved', 'received_minor' => 100000]);
        $this->asUser($owner);
        $ctx = app(TenantContext::class);
        $ctx->resolve($owner->id, 1);
        $this->assertTrue(LedgerAccess::rules(Tenant::find(1))['exports']);
        $this->travel(4)->days();
        $this->assertTrue(LedgerAccess::rules(Tenant::find(1))['exports']);
        $this->travelTo($prior);
        $this->assertFalse(LedgerAccess::rules(Tenant::find(1))['exports']);
        $ctx->clear();
    }

    public function test_expiry_manual_verification_and_isolation(): void
    {
        $this->freezeSecond();
        $owner = $this->business('pending');
        $other = $this->business();
        $employee = User::factory()->create();
        DB::table('memberships')->insert(['tenant_id' => 1, 'user_id' => $employee->id, 'role' => 'employee']);
        $url = '/workspace/1/subscription';
        $this->asUser($owner);
        $this->get($url)->assertForbidden();
        $admin = $this->setupAccounts();
        $this->post('/platform/review/1', ['decision' => 'active'])->assertRedirect();
        $this->assertTrue(Tenant::find(1)->expires_at->eq(now()->addDays(14)));
        $this->asUser($owner);
        $this->get('/workspace/1')->assertOk();
        $this->travel(15)->days();
        $this->get('/workspace/1')->assertForbidden();
        $this->get('/dashboard')->assertSee('Renew access');
        $this->get($url)->assertOk()->assertSee('00000000001')->assertSee('JazzCash')->assertSee('Meezan Bank')->assertSee('PKR 5,000');
        $data = $this->transfer(6);
        $this->post($url, $data + ['tenant_id' => 2, 'price_minor' => 1, 'status' => 'approved', 'requested_by' => $other->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('subscription_requests', ['tenant_id' => 1, 'price_minor' => 500000, 'requested_by' => $owner->id, 'status' => 'pending']);
        $this->assertDatabaseMissing('subscription_requests', ['reference' => 'TEST-2345']);
        $this->get($url)->assertSee('Awaiting payment verification');
        $this->post($url, $data)->assertSessionHasErrors('plan');
        $this->get('/workspace/1')->assertForbidden();
        $review = '/platform/subscriptions/1';
        $approve = ['decision' => 'approved', 'amount' => '5000.00', 'confirmed' => 1];
        $this->post($review, $approve)->assertForbidden();
        $this->asUser($other);
        $this->get($url)->assertNotFound();
        $this->post($url, $data)->assertNotFound();
        $this->get('/workspace/2/subscription')->assertOk()->assertDontSee('TEST-2345');
        $this->post('/workspace/2/subscription', $data)->assertSessionHasErrors('reference');
        $this->asUser($employee);
        $this->get($url)->assertForbidden();
        $this->post($url, $data)->assertForbidden();
        $this->asUser(User::factory()->create(['platform_role' => 'reviewer']));
        $this->get('/platform/subscriptions')->assertForbidden();
        $this->post($review, $approve)->assertForbidden();
        $this->post('/platform/payment-accounts/1', [])->assertForbidden();
        $this->asUser($admin);
        $this->get('/platform/subscriptions')->assertOk()->assertSee('TEST-2345');
        $this->post($review, ['amount' => '4999.99'] + $approve)->assertSessionHasErrors('amount');
        $this->post($review, ['confirmed' => 0] + $approve)->assertSessionHasErrors('confirmed');
        $this->assertFalse(Tenant::find(1)->available());
        $this->post($review, $approve)->assertSessionHasNoErrors();
        $this->post($review, $approve)->assertConflict();
        $this->get('/platform/subscriptions?status=approved')->assertOk()->assertSee('TEST-2345');
        $this->assertTrue(Tenant::find(1)->expires_at->eq(now()->timezone('Asia/Karachi')->addMonthsNoOverflow(6)));
        $this->assertFalse(Tenant::find(2)->available());
        $this->asUser($owner);
        $this->get('/workspace/1')->assertOk();
        $this->post($url, ['reference' => 'test 2345'] + $data)->assertSessionHasErrors('reference');
        $this->assertDatabaseCount('subscription_requests', 1);
        $this->asUser($admin);
        $this->post('/platform/review/1', ['decision' => 'suspended'])->assertRedirect();
        $this->travel(190)->days();
        $this->post('/platform/review/1', ['decision' => 'active'])->assertRedirect();
        $this->asUser($owner);
        $this->get($url)->assertOk();
        $this->get('/workspace/1')->assertForbidden();
    }

    public function test_disabled_accounts_rejection_correction_and_early_renewal(): void
    {
        $this->freezeSecond();
        $owner = $this->business();
        $expiry = Tenant::find(1)->expires_at;
        $url = '/workspace/1/subscription';
        $this->asUser($owner);
        $this->get($url)->assertSee('Transfers are unavailable');
        $this->post($url, $this->transfer())->assertSessionHasErrors('plan');
        $admin = $this->setupAccounts();
        $stale = $this->transfer();
        $this->post('/platform/payment-accounts/1', ['number' => '00000000999', 'title' => 'Updated test', 'active' => 1])->assertSessionHasNoErrors();
        $this->asUser($owner);
        $this->post($url, $stale)->assertSessionHasErrors('plan');
        $data = $this->transfer(12);
        $this->post($url, ['paid_on' => now()->addDays(2)->toDateString()] + $data)->assertSessionHasErrors('paid_on');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->asUser($admin);
        $this->post('/platform/subscriptions/1', ['decision' => 'rejected'])->assertSessionHasErrors('reason');
        $this->post('/platform/subscriptions/1', ['decision' => 'rejected', 'reason' => 'Recheck reference'])->assertSessionHasNoErrors();
        $this->assertTrue(Tenant::find(1)->expires_at->eq($expiry));
        $this->asUser($owner);
        $this->get($url)->assertSee('Recheck reference');
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->asUser($admin);
        $this->post('/platform/review/1', ['decision' => 'suspended']);
        $approve = ['decision' => 'approved', 'confirmed' => 1, 'amount' => '8000'];
        $this->post('/platform/subscriptions/2', $approve)->assertConflict();
        $this->post('/platform/review/1', ['decision' => 'active']);
        $this->post('/platform/subscriptions/2', $approve)->assertSessionHasNoErrors();
        $this->assertTrue(Tenant::find(1)->expires_at->eq($expiry->timezone('Asia/Karachi')->addMonthsNoOverflow(12)));
    }
}
