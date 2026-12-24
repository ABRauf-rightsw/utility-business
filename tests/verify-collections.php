<?php

use App\Http\Controllers\KhataController;
use App\Models\InvoicePayment;
use App\Models\Membership;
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

$views = 0;
$count = 0;
foreach (glob(__DIR__.'/Fixtures/market-*.json') as $file) {
    foreach (json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR) as $row) {
        $email = Str::slug($row['industry']).'@market.test';
        $owner = Membership::with(['user', 'tenant'])->whereRole('owner')->whereHas('user', fn ($q) => $q->whereEmail($email))->sole();
        if ($owner->tenant->industry !== $row['industry']) {
            throw new LogicException('Wrong market fixture');
        }
        Auth::setUser($owner->user);
        $context->resolve($owner->user_id, $owner->tenant_id);
        try {

            $controller = app(KhataController::class);
            $day = InvoicePayment::whereHas('invoice', fn ($q) => $q->whereIsSample(true))->max('received_on');
            foreach (['open', 'overdue', 'paid', 'unknown', 'collections'] as $view) {
                $input = ['samples' => '1', 'view' => $view, 'day' => $day];
                $request = Request::create('/workspace/'.$owner->tenant_id.'/khata', 'GET', $input);
                $results = $controller->index($request, $context)->getData();
                if (! $results['rows']->total() || $results['rows']->count() > 15 || $results['tenant']->id !== $owner->tenant_id) {
                    throw new RuntimeException("Unexpected $view data for fixture $count");
                }
                foreach ($results['rows'] as $item) {
                    $bill = $view === 'collections' ? $item->invoice : $item;
                    if (! $bill->is_sample || $bill->tenant_id !== $owner->tenant_id || $item->tenant_id !== $owner->tenant_id) {
                        throw new RuntimeException('Tenant or sample boundary failure');
                    }
                }
                $response = $controller->index(Request::create($request->getPathInfo(), 'GET', $input + ['export' => 1]), $context);
                $context->clear();
                ob_start();
                $response->sendContent();
                $csv = ob_get_clean();
                $context->resolve($owner->user_id, $owner->tenant_id);
                if (substr_count($csv, "\n") !== $results['rows']->total() + 1 || ! str_contains($csv, 'SAMPLE-')) {
                    throw new RuntimeException("Invalid CSV for $view");
                }
                $views++;
            }
            $count++;
        } finally {
            $context->clear();
            Auth::forgetGuards();
        }
    }
}
echo "Verified $count sample businesses, $views tenant views and $views full exports.\n";
