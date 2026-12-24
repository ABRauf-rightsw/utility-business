<?php

// Run only after tests/mysql.ps1 has finished. The next suite resets this disposable schema.
use App\Models\LedgerAccount;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ledger;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = DB::connection();
if (! $app->environment('testing') || $db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'utility_businesses_test' || $db->getConfig('host') !== '127.0.0.1' || $db->getConfig('username') !== 'utility_tests') {
    throw new LogicException('Only the isolated local test database is supported.');
}

if (isset($argv[1])) {
    [, $user,$tenant,$account,$key] = $argv;
    Auth::setUser(User::findOrFail($user));
    app(TenantContext::class)->resolve((int) $user, (int) $tenant);
    echo "Ready\n";
    flush();
    try {
        app(Ledger::class)->post((int) $account, ['kind' => 'payment', 'amount' => '60.10', 'method' => 'cash', 'posted_on' => '2025-01-01', 'description' => 'Test collection', 'request_key' => $key, 'expected' => '10000']);
        echo 'saved';
    } catch (ValidationException $e) {
        if (! str_contains($e->getMessage(), 'Balance changed')) {
            throw $e;
        }echo 'stale';
    }
    exit;
}
$user = User::factory()->create(['name' => 'Test operator', 'password' => Str::random(40)]);
$tenant = new Tenant;
$tenant->name = 'Concurrency fixture';
$tenant->industry = 'Retail';
$tenant->city = 'Multan';
$tenant->phone = '00000000000';
$tenant->status = 'active';
$tenant->expires_at = now()->addDay();
$tenant->save();
$member = new Membership;
$member->tenant_id = $tenant->id;
$member->role = 'owner';
$member->user_id = $user->id;
$member->save();
Auth::setUser($user);
app(TenantContext::class)->resolve($user->id, $tenant->id);

$ledger = app(Ledger::class);
foreach ([true, false] as $same) {
    $a = new LedgerAccount;
    $a->side = 'customer';
    $a->user_id = $user->id;
    $a->name = 'Concurrency';
    $a->identity_key = hash('sha256', (string) Str::uuid());
    $a->request_key = (string) Str::uuid();
    $a->save();
    $ledger->post($a->id, ['kind' => 'opening', 'amount' => '100', 'posted_on' => '2025-01-01', 'request_key' => (string) Str::uuid()]);
    $key = (string) Str::uuid();
    $workers = DB::transaction(function () use ($a, $user, $tenant, $key, $same) {
        Tenant::lockForUpdate()->findOrFail($tenant->id);
        $workers = [];
        for ($i = 0; $i < 2; $i++) {
            $p = new Process([PHP_BINARY, __FILE__, (string) $user->id, (string) $tenant->id, (string) $a->id, $same ? $key : (string) Str::uuid()]);
            $p->start();
            $workers[] = $p;
        }
        $deadline = time() + 25;
        foreach ($workers as $p) {
            while (! str_contains($p->getOutput(), 'Ready')) {
                if (time() > $deadline || ! $p->isRunning()) {
                    throw new RuntimeException('Worker failed');
                }usleep(5000);
            }
        }

        return $workers;
    });
    $result = [];
    foreach ($workers as $p) {
        $p->wait();
        $result[] = trim(Str::after($p->getOutput(), 'Ready'));
    }
    sort($result);
    if ($result !== ($same ? ['saved', 'saved'] : ['saved', 'stale']) || $a->refresh()->balance !== 3990 || $a->entries()->count() !== 2) {
        throw new LogicException('Race failed '.json_encode($result));
    }
    echo 'Single payment confirmed. Balance 39.90. '.implode(',',$result)."\n";
}
