<?php

namespace Database\Seeders;

use App\Models\LedgerAccount;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\SeededBusiness;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CatalogSchema;
use App\Services\Inventory;
use App\Services\IssueInvoice;
use App\Services\Ledger;
use App\Services\LedgerAccess;
use App\Services\ReceiveStock;
use App\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class MarketBusinessSeeder extends Seeder
{
    private const PEOPLE = ['Ayesha Malik', 'Umar Farooq', 'Alina Raza', 'Zaid Khan', 'Sana Ahmed', 'Bilal Aslam', 'Mehwish Ali', 'Hamza Shah', 'Hira Akhtar', 'Amir Saeed', 'Rida Tariq', 'Yasir Iqbal', 'Nida Hasan', 'Faisal Qureshi', 'Maham Khalid', 'Adnan Abbas'];

    public function run(): void
    {
        if (! app()->runningInConsole() || ! $this->command) {
            throw new RuntimeException('Run the market seeder interactively in Artisan.');
        }
        $rows = $this->fixtures();
        $owner = SeededBusiness::first()?->owner;
        $password = (string) $this->command->secret('Shared business password (8–72 bytes, use the same password to resume)');
        if (strlen($password) < 8 || strlen($password) > 72 || ($owner && ! Hash::check($password, $owner->password))) {
            throw new RuntimeException('Invalid business password.');
        }

        $done = SeededBusiness::pluck('industry')->all();
        $cities = ['Lahore', 'Karachi', 'Islamabad', 'Multan', 'Quetta', 'Peshawar', 'Faisalabad', 'Rawalpindi'];
        foreach ($rows as $index => $row) {
            if (in_array($row['industry'], $done, true)) {
                continue;
            }
            try {
                $email = Str::slug($row['shop']).'.'.bin2hex(random_bytes(10)).'@example.invalid';
                DB::transaction(function () use ($email, $password, $row, $index, $cities) {
                    $owner = new User(['name' => self::PEOPLE[$index % count(self::PEOPLE)], 'email' => $email, 'password' => $password]);
                    $owner->email_verified_at = now();
                    $owner->save();
                    $tenant = new Tenant;
                    $tenant->name = $row['shop'];
                    $tenant->industry = $row['industry'];
                    $tenant->city = $cities[$index % count($cities)];
                    $tenant->phone = sprintf('000%08d', $index + 1);
                    $tenant->status = 'active';
                    $tenant->expires_at = now()->addDays(30);
                    $tenant->address = 'Shop '.($index + 1).', Main Market, '.$tenant->city;
                    $tenant->invoice_footer = 'Thank you for your business. Please keep this receipt.';
                    $tenant->save();
                    $marker = new SeededBusiness;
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
                    $this->trade($tenant, $items, $index);
                });
            } finally {
                app(TenantContext::class)->clear();
                Auth::forgetGuards();
            }
            $this->command->line(($index + 1).' / '.count($rows).' '.$row['industry'].' '.$email);
        }
        $this->command->info('Businesses ready. Run artisan market:logins to list accounts.');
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
        $variants = match ($tenant->catalog['title']) {
            'Menu','Fresh stock','Grocery stock','Market rates','Wholesale list','Medicines & supplies' => ['', 'Twin pack', 'Family pack', 'Box of 6', 'Box of 12', 'Carton of 24'],
            'Collections','Fabric rolls' => ['', 'Navy', 'Ivory', 'Olive', 'Charcoal', 'Maroon'],
            'Vehicle stock','Equipment','Handsets' => ['', 'Plus', 'Pro', 'Max', 'Sport', 'Limited'],
            'Services','Workshop services','Programs','Event packages','Delivery rates','Stitching rates','Print rates' => ['', 'Express', 'Weekend', 'Premium', 'Group', 'Priority'],
            default => ['', 'Classic', 'Select', 'Deluxe', 'Premium', 'Signature'],
        };
        for ($i = 0; $i < 24; $i++) {
            $group = intdiv($i, 4);
            $values = $products[$i % 4];
            $product = new Product;
            $product->name = trim(array_shift($values).' '.$variants[$group]);
            $product->sku = sprintf('%s-%04d', strtoupper(substr(Str::slug($tenant->industry), 0, 3)), 1001 + $i);
            $base = Ledger::minor($values[0]);
            $price = $variants[1] === 'Twin pack' ? $base * [1, 2, 4, 6, 12, 24][$group] : intdiv($base * (100 + 10 * $group), 100);
            $values[0] = $this->decimal($price);
            foreach ($fields as $key => $field) {
                if ($group && in_array($field->label, ['Chassis reference', 'Serial reference', 'Batch number', 'Device reference', 'Lot number', 'Part number', 'Barcode', 'Asset tag', 'Listing code', 'Supplier lot', 'Batch', 'Lot'], true)) {
                    $values[$key] .= '-'.$group;
                }
                if ($field->inventory_role === 'expiry') {
                    $values[$key] = now()->addDays([7, 15, 45, 180, 270, 365][$group])->toDateString();
                }
                if ($field->label === 'Received' || $field->label === 'Rate date') {
                    $values[$key] = now()->subDays(15)->toDateString();
                }
            }
            $attributes = array_combine($fields->map->key()->all(), $values);
            $product->attributes = Validator::make($attributes, $rules)->validate();
            $product->catalog_version = $tenant->catalog_version;
            $opening = match ($i) {
                22 => 2,23 => 0,default => $price >= 10000000 ? 5 : 100 + $i * 5,
            };
            Inventory::save($product, ['fields' => $attributes, 'stock' => (string) $opening, 'reorder' => '10'], $fields);
            $items[] = ['product_id' => $product->id, 'price' => $values[0], 'quantity' => $price >= 10000000 ? '1' : (string) (1 + $i % 3)];
        }

        return $items;
    }

    private function decimal(int $minor): string
    {
        return sprintf('%d.%02d', intdiv($minor, 100), $minor % 100);
    }

    private function account(Tenant $tenant, string $side, string $name): LedgerAccount
    {
        LedgerAccess::check($tenant, $side);
        $account = new LedgerAccount;
        $account->name = $name;
        $account->side = $side;
        $account->user_id = auth()->id();
        $account->days = 7;
        $account->identity_key = hash('sha256', strtolower($name).'|');
        $account->request_key = (string) Str::uuid();
        $account->save();

        return $account;
    }

    private function post(LedgerAccount $account, string $kind, int $minor, string $description, array $extra = []): void
    {
        app(Ledger::class)->post($account->id, $extra + [
            'request_key' => (string) Str::uuid(), 'kind' => $kind, 'amount' => $this->decimal($minor),
            'direction' => 'due', 'posted_on' => now('Asia/Karachi')->toDateString(),
            'description' => $description, 'confirmed' => true,
        ]);
    }

    private function trade(Tenant $tenant, array $items, int $index): void
    {
        $today = now();
        $buyers = [];
        $suppliers = ['Al Noor Traders', 'Barkat Enterprises', 'United Distributors', 'Crescent Supply', 'Punjab Trading Co', 'Rehman Brothers'];
        foreach ($suppliers as $i => $supplier) {
            $buyer = $this->account($tenant, 'customer', self::PEOPLE[($index + $i + 1) % count(self::PEOPLE)]);
            $buyers[] = $buyer;
            $vendor = $this->account($tenant, 'vendor', $supplier);
            Carbon::withTestNow($today->copy()->subDays(18 - $i), function () use ($buyer, $vendor, $items, $i) {
                $opening = 50000 * ($i + 1);
                $this->post($buyer, 'opening', $opening, 'Balance brought forward');
                $this->post($buyer, 'payment', intdiv($opening, $i % 2 + 1), 'Cash received', ['method' => 'cash']);
                $item = $items[4 + $i];
                $quantity = Ledger::minor($item['price']) >= 10000000 ? 1 : 6 + $i;
                $receipt = app(ReceiveStock::class)->post([
                    'request_key' => (string) Str::uuid(), 'supplier' => $vendor->name,
                    'reference' => 'PO-'.(101 + $i), 'quantities' => [$item['product_id'] => (string) $quantity],
                ]);
                $cost = intdiv(Ledger::minor($item['price']) * $quantity * 4, 5);
                $this->post($vendor, 'credit', $cost, 'Stock received', ['receipt_id' => $receipt->id]);
                $this->post($vendor, 'payment', intdiv($cost, 1 + $i % 3), 'Supplier payment', ['method' => 'bank']);
            });
        }
        for ($i = 0; $i < 12; $i++) {
            Carbon::withTestNow($today->copy()->subDays(11 - $i), function () use ($i, $items, $buyers) {
                $buyer = $buyers[$i % 6];
                $lines = [$items[$i], $items[($i + 10) % 22]];
                $total = 0;
                foreach ($lines as $line) {
                    $total += Ledger::minor($line['price']) * (int) $line['quantity'];
                }
                $invoice = app(IssueInvoice::class)->issue([
                    'request_key' => (string) Str::uuid(), 'customer' => $buyer->name, 'items' => $lines,
                    'mode' => ['full', 'partial', 'credit'][($i + intdiv($i, 6)) % 3],
                    'amount' => $this->decimal(intdiv($total, 2)),
                    'method' => ['cash', 'bank', 'card', 'easypaisa', 'jazzcash'][$i % 5],
                    'due_on' => now('Asia/Karachi')->addDays(4)->toDateString(),
                ]);
                if ($invoice->balance_minor > 0) {
                    $this->post($buyer,'credit',$invoice->balance_minor,'Sale '.$invoice->number,['invoice_id' => $invoice->id]);
                }
            });
        }
    }
}
