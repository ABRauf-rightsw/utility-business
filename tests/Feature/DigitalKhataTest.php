<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Tenant;
use App\Models\User;
use App\Services\LedgerReports;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class DigitalKhataTest extends TestCase
{
    private string $url = '/workspace/1/digital-khata';

    private function owner()
    {
        $u = User::factory()->create();
        $id = DB::table('tenants')->insertGetId(['name' => 'Local market', 'city' => 'Multan', 'industry' => 'Retail', 'phone' => '00000000000', 'status' => 'active', 'expires_at' => now()->addMonth()]);
        DB::table('memberships')->insert(['tenant_id' => $id, 'user_id' => $u->id, 'role' => 'owner']);
        $this->flushSession();
        $this->actingAs($u);

        return $u;
    }

    private function account($side = 'customer', $amount = '5000', $extra = [])
    {
        $this->post($this->url.'/accounts', $extra + ['name' => 'Demo buyer', 'phone' => '03000000001', 'side' => $side, 'direction' => 'due', 'request_key' => (string) Str::uuid(), 'amount' => $amount, 'posted_on' => '2024-12-01', 'due_on' => '2024-12-12'])->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('ledger_accounts')->max('id');
    }

    private function balance($id)
    {
        return DB::table('ledger_accounts')->whereId($id)->value('balance');
    }

    private function data($account, $kind, $amount, $date = '2024-12-02', $extra = [])
    {
        return $extra + ['request_key' => (string) Str::uuid(), 'account' => $account, 'kind' => $kind, 'amount' => $amount, 'posted_on' => $date, 'expected' => (string) $this->balance($account), 'description' => 'Market order', 'method' => 'cash'];
    }

    private function add(...$args)
    {
        $payload = $this->data(...$args);
        $this->post($this->url.'/entries', $payload)->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('ledger_entries')->whereRequestKey($payload['request_key'])->value('id');
    }

    public function test_balances_dates_aging_reports_and_exports()
    {
        $this->owner();
        $c = $this->account();
        $v = $this->account('vendor', '10000');
        foreach ([[$c, '3000', '2000', '4000', '5000', 500000], [$v, '20000', '5000', '15000', '10000', 3000000]] as [$id,$x,$y,$z,$p,$balance]) {
            $this->add($id, 'credit', $x);
            $this->add($id, 'payment', $y, '2024-12-03');
            $this->add($id, 'credit', $z, '2024-12-04');
            $entry = $this->add($id, 'payment', $p, '2024-12-05');
            $this->assertSame($balance, $this->balance($id));
            $this->get($this->url.'/account/'.$id)->assertOk()->assertSee('Market order')
                ->assertSee('data-dialog="reverse-'.$entry.'"', false)
                ->assertSeeInOrder(['</table>', 'id="reverse-'.$entry.'"', 'action="'.$this->url.'/entries/'.$entry.'/reverse"', 'Confirm reversal'], false);
        }
        foreach (['', '/accounts/customer', '/accounts/vendor', '/transactions', '/reminders', '/settings', '/entries/'.$entry.'/receipt'] as $path) {
            $this->get($this->url.$path)->assertOk();
        }
        foreach (array_keys(LedgerReports::VIEWS) as $view) {
            $this->get($this->url.'/reports?view='.$view)->assertOk();
        }
        $this->get($this->url.'/reports?view=day&day=2025-01-01')->assertSee('30,000.00')->assertSee('5,000.00');
        $this->get($this->url.'/reports?view=day&side=customer&day=2024-12-05')->assertSee('10,000.00')->assertSee('5,000.00');
        $this->get($this->url.'/reports?view=aging')->assertSee('5,000.00');
        $this->add($c, 'credit', '0.01', '2024-12-01');
        $this->get($this->url.'/account/'.$c.'?period=custom&from=2024-12-03&to=2024-12-04')->assertSee('8,000.01')->assertSee('10,000.01');
        $this->get($this->url.'/account/'.$c.'?export=print')->assertOk()->assertSee('Market order');
        $pdf = $this->get($this->url.'/entries/'.$entry.'/receipt?export=pdf')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $res = $this->get($this->url.'/reports?view=day&export=xlsx')->assertOk();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        $this->assertStringContainsString('30,000.00', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
    }

    public function test_advance_manual_allocation_reversals_and_duplicates()
    {
        $this->owner();
        $id = $this->account();
        $charge = $this->add($id, 'credit', '3000');
        $pay = $this->data($id, 'payment', '3500', '2024-12-04', ['allocations' => [$charge => '2000']]);
        foreach ([1, 2] as $i) {
            $this->post($this->url.'/entries', $pay)->assertSessionHasNoErrors();
        }
        $this->assertDatabaseHas('ledger_entries', ['id' => $charge, 'residual' => 100000]);
        $this->assertDatabaseCount('ledger_allocations', 2);
        $payment = DB::table('ledger_entries')->whereKind('payment')->value('id');
        $this->post($this->url."/entries/$payment/reverse", ['request_key' => Str::uuid()->toString()])->assertSessionHasErrors('reason');
        $this->post($this->url."/entries/$payment/reverse", ['request_key' => Str::uuid()->toString(), 'reason' => 'Wrong payer'])->assertSessionHasNoErrors();
        $this->assertSame(800000, $this->balance($id));
        $this->add($id, 'payment', '8050.25');
        $this->assertSame(-5025, $this->balance($id));
        $this->add($id, 'refund', '50.25', '2024-12-06', ['reason' => 'Return excess']);
        $this->assertSame(0, $this->balance($id));
        $this->add($id, 'discount', '100', '2024-12-07', ['reason' => 'Rebate']);
        $this->assertSame(-10000, $this->balance($id));
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_linked_invoice_updates_both_ways_without_recursion()
    {
        $this->owner();
        $id = $this->account();
        $day = now('Asia/Karachi')->toDateString();
        $this->post('/workspace/1/invoices', ['request_key' => (string) Str::uuid(), 'customer' => 'Demo buyer', 'items' => [['description' => 'Rice', 'quantity' => '5', 'price' => '200']], 'mode' => 'credit', 'due_on' => $day])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('ledger_entries', 1);
        $charge = $this->add($id, 'credit', '1000', $day, ['invoice_id' => 1, 'confirmed' => 1]);
        $this->add($id, 'payment', '250.50', $day, ['allocations' => [$charge => '250.50']]);
        $this->assertDatabaseHas('invoices', ['balance_minor' => 74950]);
        $this->post('/workspace/1/invoices/1/payments', ['mode' => 'full', 'method' => 'bank', 'request_key' => (string) Str::uuid(), 'expected' => '74950'])->assertSessionHasNoErrors();
        $this->assertSame(500000, $this->balance($id));
        $this->assertDatabaseCount('invoice_payments', 2);
        $this->assertDatabaseHas('ledger_entries', ['id' => $charge, 'residual' => 0]);
        $payment = DB::table('ledger_entries')->max('id');
        $this->post($this->url."/entries/$payment/reverse", ['request_key' => (string) Str::uuid(), 'reason' => 'Correction'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('invoices', ['balance_minor' => 74950]);
        $this->assertSame(574950, $this->balance($id));
    }

    public function test_permissions_limits_uploads_and_isolation()
    {
        Storage::fake('local');
        $first = $this->owner();
        $a = $this->account('customer', '100', ['limit' => '120']);
        $this->post($this->url.'/settings', ['language' => 'ur', 'policy' => 'block', 'frequency' => 1])->assertSessionHasNoErrors();
        $this->post($this->url.'/entries', $this->data($a, 'credit', '21'))->assertSessionHasErrors('transaction');
        $this->post($this->url.'/entries', $this->data($a, 'credit', '10', '2024-12-02', ['evidence' => UploadedFile::fake()->create('test.txt', 1)]))->assertSessionHasErrors('evidence');
        $id = $this->add($a, 'credit', '10', '2024-12-02', ['evidence' => UploadedFile::fake()->image('proof.png')]);
        $path = $this->url."/entries/$id/evidence";
        $this->get($path)->assertOk();
        $files = Storage::disk('local')->allFiles();
        $this->assertCount(1, $files);
        $this->assertStringEndsWith('.webp', $files[0]);
        $this->post($this->url.'/entries', $this->data($a, 'credit', '100', '2024-12-02', ['evidence' => UploadedFile::fake()->image('failed.jpg')]))->assertSessionHasErrors('transaction');
        $this->assertSame($files, Storage::disk('local')->allFiles());
        $this->post($this->url."/account/$a/message")->assertStatus(303);
        $this->assertDatabaseCount('ledger_reminders', 1);
        $this->post($this->url."/account/$a/message")->assertSessionHasErrors('transaction');
        $this->owner();
        $two = '/workspace/2/digital-khata';
        $this->get($path)->assertNotFound();
        $this->get("$two/entries/$id/evidence")->assertNotFound();
        $this->get("$two/account/$a?export=pdf")->assertNotFound();
        $this->get("$two/transactions")->assertOk()->assertDontSee('Market order');
        $this->post("$two/account/$a/message")->assertNotFound();
        $this->post("$two/entries", $this->data($a, 'payment', '10'))->assertNotFound();
        $staff = User::factory()->create();
        DB::table('memberships')->insert(['tenant_id' => 1, 'user_id' => $staff->id, 'role' => 'employee', 'permissions' => '["ledgerCustomer"]']);
        $this->flushSession();
        $this->actingAs($staff);
        $this->get($this->url.'/accounts/vendor')->assertForbidden();
        $this->post($this->url.'/entries', $this->data($a, 'payment', '10'))->assertForbidden();
        $this->get($this->url."/account/$a?export=xlsx")->assertForbidden();
        $this->get($this->url.'/reports')->assertForbidden();
        $this->flushSession();
        $this->actingAs(User::factory()->create(['platform_role' => 'super']));
        $this->get('/platform/digital-khata')->assertOk()->assertDontSee('Demo buyer');
        $this->get($this->url)->assertNotFound();
        $this->post('/platform/digital-khata/business/1', ['customer' => 0, 'vendor' => 0, 'monthly' => 0])->assertSessionHasNoErrors();
        $this->flushSession();
        $this->actingAs($first)->get($this->url.'/accounts/customer')->assertForbidden();
        $this->assertDatabaseCount('ledger_entries', 2);
    }

    public function test_corrections_terms_and_aging_boundaries()
    {
        $owner = $this->owner();
        $today = now('Asia/Karachi')->toImmutable();
        $id = $this->account('customer', '100', ['direction' => 'none', 'limit' => '2000']);
        foreach ([0, 1, 30, 31, 60, 61, 90, 91] as $age) {
            $entry = $this->add($id, 'credit', '100', '2024-11-10', ['due_on' => $today->subDays($age)->toDateString()]);
        }
        $aging = $this->get($this->url.'/reports?view=aging')->assertOk()->viewData('report')['totals'];
        foreach (['current' => 10000, 'a30' => 20000, 'a60' => 20000, 'a90' => 20000, 'older' => 10000] as $key => $v) {
            $this->assertEquals($v, $aging[$key]);
        }
        $fix = ['request_key' => (string) Str::uuid(), 'reason' => 'Decimal error', 'corrected' => '20.01'];
        foreach ([1, 2] as $n) {
            $this->post($this->url."/entries/$entry/reverse", $fix)->assertSessionHasNoErrors();
        }
        $this->assertSame(72001, $this->balance($id));
        $this->assertDatabaseCount('ledger_entries', 10);
        $this->post($this->url.'/settings', ['language' => 'roman', 'frequency' => 3, 'policy' => 'override']);
        $this->post($this->url.'/entries', $this->data($id, 'credit', '1500'))->assertSessionHasErrors('transaction');
        $this->add($id, 'credit', '1500', '2024-12-03', ['override_reason' => 'Owner approved']);
        $this->assertDatabaseHas('ledger_entries', ['override_reason' => 'Owner approved']);
        $this->post($this->url."/account/$id/archive", ['active' => 0])->assertRedirect();
        $this->post($this->url.'/entries', $this->data($id, 'payment', '10'))->assertSessionHasErrors('transaction');
        $this->post($this->url."/account/$id/archive", ['active' => 1])->assertRedirect();
        $admin = User::factory()->create(['platform_role' => 'super']);
        $t = Tenant::find(1);
        $t->subscription_plan_id = 1;
        $t->save();
        $this->flushSession();
        $this->actingAs($admin);
        $this->post('/platform/digital-khata/plan/1', ['enabled' => 1, 'customer' => 1, 'vendor' => 1, 'monthly' => 1])->assertRedirect();
        $this->flushSession();
        $this->actingAs($owner);
        $this->get($this->url.'/reports')->assertForbidden();
        $this->get($this->url."/account/$id?export=pdf")->assertForbidden();
        $this->post($this->url.'/entries', $this->data($id, 'payment', '10'))->assertSessionHasErrors('limit');
        $this->assertSame(222001, $this->balance($id));
    }

    public function test_vendor_delivery_and_customer_split_payment()
    {
        $owner = $this->owner();
        $v = $this->account('vendor', '100', ['direction' => 'advance']);
        $this->assertSame(-10000, $this->balance($v));
        $delivery = DB::table('stock_receipts')->insertGetId(['tenant_id' => 1, 'user_id' => $owner->id, 'supplier' => 'Demo wholesaler', 'request_key' => (string) Str::uuid(), 'fingerprint' => hash('sha256', 'digital')]);
        $source = ['receipt_id' => $delivery, 'confirmed' => 1];
        $this->add($v, 'credit', '400', '2024-12-02', $source);
        $this->post($this->url.'/entries', $this->data($v, 'credit', '400', '2024-12-02', $source))->assertSessionHasErrors('transaction');
        $this->add($v, 'return', '50', '2024-12-03', ['reason' => 'Damaged crate']);
        $this->add($v, 'payment', '250');
        $this->assertSame(0, $this->balance($v));
        $this->assertDatabaseCount('stock_movements', 0);
        $c = $this->account('customer', '0', ['direction' => 'none']);
        $today = now('Asia/Karachi')->toDateString();
        foreach ([1, 2] as $i) {
            $this->post('/workspace/1/invoices', ['request_key' => (string) Str::uuid(), 'customer' => 'Demo buyer', 'items' => [['description' => 'Tea', 'quantity' => '1', 'price' => '500']], 'mode' => 'credit', 'due_on' => $today])->assertSessionHasNoErrors();
            $ids[] = $this->add($c, 'credit', '500', $today, ['invoice_id' => $i, 'confirmed' => 1]);
        }
        $this->add($c, 'payment', '650.25', $today, ['method' => 'cheque', 'allocations' => [$ids[1] => '500']]);
        $this->assertDatabaseHas('invoices', ['id' => 1, 'balance_minor' => 34975]);
        $this->assertDatabaseHas('invoices', ['id' => 2, 'balance_minor' => 0]);
        $this->assertSame(34975, $this->balance($c));
        $this->assertDatabaseCount('invoice_payments', 2);
    }

    public function test_failed_attachment_write_rolls_back_and_confirmation_is_a_draft()
    {
        Storage::fake('local');
        $this->owner();
        $account = $this->account();
        $entry = $this->add($account, 'payment', '45.25');
        $this->postJson($this->url."/account/$account/message", ['payment' => $entry])->assertOk()->assertJsonPath('url', fn ($url) => str_starts_with($url, 'https://wa.me/923000000001?') && str_contains(rawurldecode($url), '45.25'));
        $this->assertDatabaseHas('ledger_reminders', ['kind' => 'confirmation', 'account_id' => $account]);
        $event = 'eloquent.creating: '.Attachment::class;
        Event::listen($event, function ($file) {
            if ($file->kind === 'evidence') {
                throw new \RuntimeException('Simulated storage metadata error');
            }
        });
        $this->withoutExceptionHandling();
        try {
            $this->post($this->url.'/entries', $this->data($account, 'credit', '7', '2024-12-06', ['evidence' => UploadedFile::fake()->image('fixture.png')]));
            $this->fail('Expected failed upload.');
        } catch (\RuntimeException $ex) {
            $this->assertSame('Simulated storage metadata error', $ex->getMessage());
        } finally {
            Event::forget($event);
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('ledger_entries', 2);
        $this->assertSame(495475, $this->balance($account));
    }

    public function test_workbook_keeps_user_text_literal()
    {
        $this->owner();
        $id = $this->account();
        $this->add($id, 'credit', '25', '2024-12-06', ['reference' => '=1+1']);
        $response = $this->get($this->url.'/account/'.$id.'?export=xlsx')->assertOk();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('=1+1', $xml);
        $this->assertStringNotContainsString('<f>', $xml);
        $zip->close();
    }
}
