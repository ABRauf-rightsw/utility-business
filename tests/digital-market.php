<?php

use App\Http\Controllers\DigitalKhataController;
use App\Models\LedgerAccount;
use App\Models\LedgerEntry;
use App\Models\Membership;
use App\Services\Ledger;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$conn = DB::connection();
if (! $app->environment('local') || ! config('business.local_market') || $conn->getDatabaseName() !== 'utility_businesses' || $conn->getConfig('username') !== 'utility_local' || $conn->getConfig('host') !== '127.0.0.1') {
    throw new LogicException('Local market database only.');
}

$context = app(TenantContext::class);
foreach (['grocery', 'pharmacy'] as $market) {
    $m = Membership::with(['tenant', 'user'])->whereRole('owner')->whereHas('user', fn ($q) => $q->whereEmail($market.'@market.test'))->sole();
    Auth::setUser($m->user);
    $context->resolve($m->user_id, $m->tenant_id);
    try {
        foreach (['customer', 'vendor'] as $side) {
            $name = $side === 'customer' ? 'Practice · Model Town Store' : 'Practice · Lahore Distribution';
            $vendor = $side === 'vendor';
            $amounts = $vendor ? ['10000', '20000', '5000', '15000', '10000'] : ['5000', '3000', '2000', '4000', '5000'];
            $controller = app(DigitalKhataController::class);
            $ledger = app(Ledger::class);
            DB::transaction(function () use ($controller, $ledger, $name, $side, $amounts, $vendor, $market) {
                if (LedgerAccount::whereName($name)->exists()) {
                    return;
                }
                $controller->saveAccount(Request::create('/', 'POST', ['side' => $side, 'name' => $name, 'request_key' => (string) Str::uuid(), 'direction' => 'due', 'amount' => $amounts[0], 'posted_on' => '2026-12-01', 'due_on' => '2026-12-07', 'days' => 14, 'limit' => '50000', 'notes' => 'Local practice only. No money changed hands.']), $ledger);
                $a = LedgerAccount::whereName($name)->sole();
                for ($i = 1; $i <= 4; $i++) {
                    $ledger->post($a->id, ['kind' => $i % 2 ? 'credit' : 'payment', 'amount' => $amounts[$i], 'posted_on' => '2026-12-0'.($i + 1), 'method' => $i === 2 ? 'cash' : 'bank', 'request_key' => (string) Str::uuid(), 'reference' => 'PRACTICE-'.$i, 'description' => $i % 2 ? ($market === 'grocery' ? 'Rice and cooking oil' : 'Pharmacy supplies') : 'Practice installment']);
                }
                if ($a->refresh()->balance !== ($vendor ? 3000000 : 500000)) {
                    throw new LogicException('Unexpected balance');
                }
            });
        }
        echo "$market ".$m->tenant_id.' '.LedgerEntry::count()." entries\n";
    } finally {
        $context->clear();
        Auth::forgetGuards();
    }
}
