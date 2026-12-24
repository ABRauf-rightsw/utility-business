<?php

use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Product;
use App\Services\IssueInvoice;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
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

$created = 0;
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
            $template = Invoice::with('items')->whereNumber('SAMPLE-001')->whereIsSample(true)->sole();
            $today = now($owner->tenant->timezone)->toImmutable();
            $last = in_array($row['industry'], ['Grocery', 'Pharmacy'], true) ? 30 : 5;
            for ($i = 2; $i <= $last; $i++) {
                if (Invoice::whereNumber(sprintf('SAMPLE-%03d', $i))->exists()) {
                    continue;
                }
                $item = $template->items[($i - 2) % count($template->items)];
                $price = $item->unit_price_minor;
                $qty = 1 + ($i % 4);
                $mode = match ($i % 4) {
                    0 => 'full',1,3 => 'partial',2 => 'credit'
                };
                $paid = intdiv($price * $qty, 2);
                if (! $paid) {
                    $mode = 'full';
                }
                $input = [
                    'request_key' => (string) Str::uuid(),
                    'customer' => 'Practice · '.['Multan Traders', 'Counter customer', 'Model Town Store', 'City Supplies', 'Lahore Wholesale', 'Local customer', 'Market Corner'][$i % 7].' '.$i,
                    'customer_phone' => '000'.str_pad((string) $i, 8, '0', STR_PAD_LEFT),
                    'items' => [['description' => $item->description, 'product_id' => Product::find($item->product_id)?->id, 'quantity' => $qty, 'price' => str_replace(',', '', Invoice::amount($price))]],
                    'mode' => $mode, 'amount' => str_replace(',', '', Invoice::amount($paid)), 'method' => ['cash', 'easypaisa', 'card', 'jazzcash', 'bank'][$i % 5],
                    'due_on' => $today->addDays($i % 4 === 2 ? -2 : ($i % 5))->toDateString(),
                    'received_on' => $today->toDateString()];
                app(IssueInvoice::class)->issue($input, true, $i, $today->subDays(7)->toDateString());
                $created++;
            }
            $count++;
        } finally {
            $context->clear();
            Auth::forgetGuards();
        }
    }
}
echo "Checked $count owners. Added $created practice invoices.\n";
