<?php

// Run only after tests/mysql.ps1 has finished. The next suite resets this disposable schema.
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Membership;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CollectInvoice;
use App\Services\Inventory;
use App\Services\IssueInvoice;
use App\Services\ReceiveStock;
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
    [, $operation,$user,$tenant,$product,$key] = $argv;
    Auth::setUser(User::findOrFail($user));
    app(TenantContext::class)->resolve((int) $user, (int) $tenant);
    echo "Ready\n";
    flush();
    if ($operation === 'receive') {
        app(ReceiveStock::class)->post(['request_key' => $key, 'quantities' => [(int) $product => '1']]);
        echo 'received';
    } elseif ($operation === 'collect') {
        try {
            app(CollectInvoice::class)->record(Invoice::sole()->id, ['mode' => 'partial', 'expected' => 'unknown', 'amount' => '0.60', 'method' => 'cash', 'due_on' => now('Asia/Karachi')->toDateString(), 'request_key' => $key]);
            echo 'collected';
        } catch (ValidationException $e) {
            if (! isset($e->errors()['amount'])) {
                throw $e;
            }
            echo 'stale';
        }
    } elseif ($operation === 'sell') {
        try {
            app(IssueInvoice::class)->issue(['request_key' => $key, 'customer' => 'Synthetic sale', 'items' => [['product_id' => (int) $product, 'quantity' => 1, 'price' => '1.00']]]);
            echo 'sold';
        } catch (ValidationException $e) {
            if (! isset($e->errors()['items.0.quantity'])) {
                throw $e;
            }
            echo 'shortage';
        }
    } else {
        throw new LogicException('Unknown operation');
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
$item = new Product;
$item->sku = 'TEST';
$item->name = 'Test item';
$item->attributes = [];
DB::transaction(fn () => Inventory::save($item, ['stock' => '0'], collect()));

foreach (['receive', 'sell', 'collect'] as $operation) {
    $key = (string) Str::uuid();
    // Hold the same record lock both workers need until both have booted.
    $workers = DB::transaction(function () use ($user, $tenant, $item, $key, $operation) {
        if ($operation === 'collect') {
            Invoice::lockForUpdate()->sole();
        } else {
            Tenant::lockForUpdate()->findOrFail($tenant->id);
        }
        $workers = [];
        for ($i = 0; $i < 2; $i++) {
            $process = new Process([PHP_BINARY, __FILE__, $operation, (string) $user->id, (string) $tenant->id, (string) $item->id, $operation !== 'receive' ? (string) Str::uuid() : $key]);
            $process->start();
            $workers[] = $process;
        }
        $until = microtime(true) + 20;
        foreach ($workers as $process) {
            while (! str_contains($process->getOutput(), 'Ready')) {
                if (! $process->isRunning() || microtime(true) > $until) {
                    throw new RuntimeException('Worker failed to reach the start barrier.');
                }
                usleep(10000);
            }
        }
        usleep(200000);

        return $workers;
    });
    $outcomes = [];
    foreach ($workers as $worker) {
        if ($worker->wait() !== 0) {
            throw new RuntimeException('Worker failed.');
        }
        $outcomes[] = trim(Str::after($worker->getOutput(), 'Ready'));
    }
    sort($outcomes);
    $expected = match ($operation) {
        'receive' => ['received', 'received'],'collect' => ['collected', 'stale'],default => ['shortage', 'sold']
    };
    if ($outcomes !== $expected || $item->refresh()->stock_milli !== ($operation === 'receive' ? 1000 : 0)) {
        throw new RuntimeException('Unexpected concurrent stock outcome.');
    }
    echo $operation.' passed. Balance '.$item->balance().PHP_EOL;
}
if (Invoice::count() !== 1 || StockReceipt::count() !== 1 || StockMovement::count() !== 3 || StockMovement::sum('delta_milli') != 0) {
    throw new RuntimeException('Invalid stock journal.');
}
echo "Verified one receipt, one invoice and three movements including opening stock.\n";

if (Invoice::sole()->balance_minor !== 40 || InvoicePayment::count() !== 1 || InvoicePayment::sum('amount_minor') != 60) {
    throw new RuntimeException('Collection race produced an inconsistent balance');
}
echo "Verified one 60 paisa payment and a 40 paisa balance.\n";
