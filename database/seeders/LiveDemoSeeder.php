<?php

namespace Database\Seeders;

use App\Models\LedgerAccount;
use App\Models\LiveDemoWorkspace;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CatalogSchema;
use App\Services\Inventory;
use App\Services\IssueInvoice;
use App\Services\Ledger;
use App\Services\LedgerAccess;
use App\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class LiveDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->runningInConsole() || ! $this->command) {
            throw new RuntimeException('Run the demo seeder interactively in Artisan.');
        }
        $rows = $this->fixtures();
        $owner = LiveDemoWorkspace::first()?->owner;
        $password = (string) $this->command->secret('Shared demo password (8–72 bytes, use the same password to resume)');
        if (strlen($password) < 8 || strlen($password) > 72 || ($owner && ! Hash::check($password, $owner->password))) {
            throw new RuntimeException('Invalid demo password.');
        }

        $done = LiveDemoWorkspace::pluck('industry')->all();
        $cities = ['Lahore', 'Karachi', 'Islamabad', 'Multan', 'Quetta', 'Peshawar', 'Faisalabad', 'Rawalpindi'];
        foreach ($rows as $index => $row) {
            if (in_array($row['industry'], $done, true)) {
                continue;
            }
            try {
                $email = Str::slug($row['industry']).'.'.bin2hex(random_bytes(10)).'@example.invalid';
                DB::transaction(function () use ($email, $password, $row, $index, $cities) {
                    $owner = new User(['name' => 'Demo owner', 'email' => $email, 'password' => $password]);
                    $owner->email_verified_at = now();
                    $owner->save();
                    $tenant = new Tenant;
                    $tenant->name = '[DEMO] '.$row['shop'];
                    $tenant->industry = $row['industry'];
                    $tenant->city = $cities[$index % count($cities)];
                    $tenant->phone = sprintf('000%08d', $index + 1);
                    $tenant->status = 'active';
                    $tenant->expires_at = now()->addDays(30);
                    $tenant->invoice_footer = 'DEMO ONLY — No money owed or received.';
                    $tenant->save();
                    $marker = new LiveDemoWorkspace;
                    $marker->tenant_id = $tenant->id;
                    $marker->user_id = $owner->id;
                    $marker->industry = $tenant->industry;
                    $marker->save();
                    $member = new Membership;
                    $member->tenant_id = $tenant->id;
                    $member->user_id = $owner->id;
                    $member->role = 'owner';
                    $member->save();
                    app(CatalogSchema::class)->provision($tenant);
                    Auth::setUser($owner);
                    app(TenantContext::class)->resolve($owner->id, $tenant->id);
                    $items = $this->catalog($row['products'], $tenant);
                    $this->sales($items);
                    $this->khata($tenant, $row['products']);

                });
            } finally {
                app(TenantContext::class)->clear();
                Auth::forgetGuards();
            }
            $this->command->line(($index + 1).' / '.count($rows).' '.$row['industry'].' '.$email);
        }
        $this->command->info('Demo workspaces ready. Run artisan demo:logins to list accounts.');
    }

    protected function fixtures(): array
    {
        $rows = [];
        foreach (glob(base_path('tests/Fixtures/market-*.json')) as $file) {
            array_push($rows, ...json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR));
        }
        if (array_column($rows, 'industry') !== config('business.industries')) {
            throw new RuntimeException('Missing or mismatched tests/Fixtures/market-*.json files.');
        }

        return $rows;
    }

    private function catalog(array $products, Tenant $tenant): array
    {
        $fields = ProductField::ordered()->get();
        $rules = $fields->mapWithKeys(fn ($field) => [$field->key() => $field->rules()])->all();
        $items = [];
        for ($i = 0; $i < 24; $i++) {
            $values = $products[$i % count($products)];
            $product = new Product;
            $product->name = array_shift($values).($i < 4 ? '' : ' · Lot '.(intdiv($i, 4) + 1));
            $product->sku = sprintf('DEMO-%03d', $i + 1);
            $attributes = array_combine($fields->map->key()->all(), $values);
            $product->attributes = Validator::make($attributes, $rules)->validate();
            $product->catalog_version = $tenant->catalog_version;
            Inventory::save($product, ['fields' => $attributes, 'stock' => (string) match ($i) {
                22 => 2,23 => 0,default => 100 + $i * 5
            }, 'reorder' => '10'], $fields);
            $items[] = ['product_id' => $product->id, 'price' => $values[0], 'quantity' => (string) (1 + $i % 3)];
        }

        return $items;
    }

    private function sales(array $items): void
    {
        $today = now();
        for ($i = 0; $i < 12; $i++) {
            Carbon::withTestNow($today->copy()->subDays(11 - $i), function () use ($i, $items) {
                app(IssueInvoice::class)->issue([
                    'request_key' => (string) Str::uuid(),
                    'customer' => 'Demo buyer '.(1 + $i % 6),
                    'items' => [$items[$i], $items[($i + 10) % 22]],
                    'mode' => ['full', 'partial', 'credit'][$i % 3],
                    'amount' => '5.00',
                    'method' => ['cash', 'bank', 'card', 'easypaisa', 'jazzcash'][$i % 5],
                    'due_on' => now('Asia/Karachi')->addDays(4)->toDateString(),
                ]);
            });
        }
    }

    private function khata(Tenant $tenant, array $products): void
    {
        $ledger = app(Ledger::class);
        $today = now($tenant->timezone);
        foreach (['customer' => 'Demo buyer', 'vendor' => 'Demo supplier'] as $side => $label) {
            for ($i = 1; $i <= 6; $i++) {
                LedgerAccess::check($tenant, $side);
                $account = new LedgerAccount;
                $account->name = $label.' '.$i;
                $account->side = $side;
                $account->user_id = auth()->id();
                $account->days = 7;
                $account->identity_key = hash('sha256', strtolower($account->name).'|');
                $account->request_key = (string) Str::uuid();
                $account->save();
                $amount = $i * ($side === 'vendor' ? 2500 : 1000);
                foreach (['opening' => [$amount, 20], 'credit' => [$amount * 2, 10 - $i], 'payment' => [$amount * (1 + $i % 4), 0]] as $kind => [$value,$ago]) {
                    $ledger->post($account->id, [
                        'request_key' => (string) Str::uuid(), 'kind' => $kind, 'amount' => (string) $value,
                        'direction' => 'due', 'posted_on' => $today->copy()->subDays($ago)->toDateString(),
                        'method' => ['cash', 'bank', 'jazzcash'][$i % 3],
                        'description' => match ($kind) {
                            'opening' => 'Demo opening balance','credit' => $products[$i % 4][0],default => 'Demo settlement'
                        },
                    ]);
                }
            }
        }
    }
}
