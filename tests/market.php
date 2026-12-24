<?php

// CLI only. Kept outside the deployment archive and regular seeders.
use App\Models\Activity;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\Tenant;
use App\Models\User;
use App\Services\CatalogSchema;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$connection = DB::connection();
if (! $app->environment('local') || ! config('business.local_market') || $connection->getDriverName() !== 'mysql' || $connection->getConfig('host') !== '127.0.0.1' || $connection->getDatabaseName() !== 'utility_businesses' || $connection->getConfig('username') !== 'utility_local') {
    throw new LogicException('Requires the local Laragon fixture database.');
}
$password = getenv('MARKET_OWNER_PASSWORD');
if (! $password || strlen($password) < 8) {
    throw new LogicException('Supply the local owner password through the environment.');
}
$mode = $argv[1] ?? '';
if (! in_array($mode, ['seed', 'verify'], true)) {
    throw new LogicException('Use seed or verify.');
}
$rows = [];
foreach (glob(__DIR__.'/Fixtures/market-*.json') as $file) {
    array_push($rows, ...json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR));
}
if (array_column($rows, 'industry') !== config('business.industries')) {
    throw new LogicException('Missing or unexpected industry.');
}
$cities = explode('|', 'Lahore|Karachi|Rawalpindi|Islamabad|Faisalabad|Multan|Peshawar|Quetta|Gujranwala|Hyderabad|Sialkot|Bahawalpur|Sukkur|Abbottabad|Gujrat|Sargodha|Mardan|Sahiwal|Mirpur|Gilgit');
$owners = explode('|', 'Ayesha Malik|Hamza Iqbal|Zain Ali|Sana Raza|Farhan Khan|Hira Ahmed|Ali Shah|Fatima Noor|Asad Siddiqui|Amina Tariq|Usman Javed|Zara Hassan|Bilal Qureshi|Sadia Anwar|Omar Saeed|Maryam Akhtar|Hassan Aziz');
$context = app(TenantContext::class);
$schema = app(CatalogSchema::class);
$created = 0;
$directory = [];
foreach ($rows as $i => $row) {
    $industry = $row['industry'];
    $email = Str::slug($industry).'@market.test';
    if ($mode === 'seed' && ! User::whereEmail($email)->exists()) {
        DB::transaction(function () use ($row, $industry, $email, $i, $password, $owners, $cities, $context, $schema) {
            $user = new User(['name' => $owners[$i % count($owners)], 'email' => $email, 'password' => $password]);
            $user->email_verified_at = now();
            $user->save();
            $tenant = new Tenant;
            $tenant->name = $row['shop'];
            $tenant->industry = $industry;
            $tenant->phone = '000'.str_pad($i + 1, 8, '0', STR_PAD_LEFT);
            $tenant->city = $cities[$i % count($cities)];
            $tenant->status = 'active';
            $tenant->expires_at = now()->addYear();
            $tenant->save();
            $member = new Membership;
            $member->tenant_id = $tenant->id;
            $member->user_id = $user->id;
            $member->role = 'owner';
            $member->save();
            $schema->provision($tenant);
            $context->resolve($user->id, $tenant->id);
            try {
                $fields = ProductField::ordered()->get();
                foreach ($row['products'] as $index => $values) {
                    $product = new Product;
                    $product->name = array_shift($values);
                    $product->sku = sprintf('ITEM-%03d', $index + 1);
                    $attributes = array_combine($fields->map->key()->all(), $values);
                    $product->attributes = Validator::make($attributes, $fields->mapWithKeys(fn ($f) => [$f->key() => $f->rules()])->all())->validate();
                    $product->catalog_version = $tenant->catalog_version;
                    $product->save();
                    $event = new Activity;
                    $event->action = 'Added local sample '.$product->name;
                    $event->user_id = $user->id;
                    $event->save();
                }
            } finally {
                $context->clear();
            }
        });
        $created++;
    }
    $member = Membership::whereHas('user', fn ($q) => $q->whereEmail($email))->with(['tenant', 'user'])->sole();
    if ($member->tenant->industry !== $industry || $member->user->platform_role !== null || $member->role !== 'owner' || ! $member->user->hasVerifiedEmail()) {
        throw new LogicException("Account mismatch $email");
    }
    $directory[] = [$member->tenant_id, $industry, $member->tenant->name, $member->tenant->city, $email, $member->tenant->expires_at->toDateString()];
    if (($i + 1) % 20 === 0) {
        echo 'Read '.($i + 1)." accounts\n";
    }
}
if ($mode === 'seed') {
    echo "Created $created owners. Existing owners unchanged.\n";
    exit;
}
config(['session.driver' => 'array', 'cache.default' => 'array']);
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$check = function ($url, $status, $text = null) use ($kernel) {
    $request = Request::create('http://127.0.0.1:8018'.$url, 'GET');
    $response = $kernel->handle($request);
    if ($response->getStatusCode() !== $status || ($text !== null && ! str_contains($response->getContent(), e($text)))) {
        throw new RuntimeException("$url expected $status, received ".$response->getStatusCode().' or expected content absent.');
    }
    $kernel->terminate($request, $response);
};
$verified = [];
$items = 0;
$fieldCount = 0;
foreach ($directory as $i => [$id,$industry,$name,$city,$email,$expiry]) {
    if (! Auth::attempt(['email' => $email, 'password' => $password])) {
        throw new RuntimeException("Login failed $email");
    }
    try {
        $context->resolve(Auth::id(), $id);
        $fields = ProductField::ordered()->get();
        $products = Product::orderBy('id')->get();
        $expected = $rows[$i]['products'];
        if (count($expected) !== $products->count() || $fields->pluck('label')->all() !== array_column(config('business.templates')[$industry]['fields'], 'label')) {
            throw new LogicException("Schema or row count mismatch $industry");
        }
        foreach ($products as $j => $product) {
            $actual = [$product->name];
            foreach ($fields as $field) {
                $value = $product->attributes[$field->key()];
                Validator::make(['value' => $value], ['value' => $field->rules()])->validate();
                $actual[] = $value;
            }
            if ($actual !== $expected[$j] || $product->tenant_id !== $id || count($product->attributes) !== count($fields)) {
                throw new LogicException("Incorrect stored values $industry");
            }
            $items++;
        }
        $context->clear();
        $check('/dashboard', 200, $name);
        $check('/workspace/'.$id, 200, $name);
        $check('/workspace/'.$id.'/catalog', 200, $products->first()->name);
        $check('/workspace/'.$directory[($i + 1) % count($directory)][0].'/catalog', 404);
        $fieldCount += $fields->count();
        $verified[] = [$id, $industry, $name, $city, $email, $expiry, $fields->count(), $products->count(), 'http://127.0.0.1:8018/workspace/'.$id.'/catalog', 'PASS'];
    } finally {
        $context->clear();
        Auth::logout();
        Auth::forgetGuards();
    }
    if (($i + 1) % 10 === 0) {
        echo 'Verified '.($i + 1)." owners\n";
    }
}
$out = fopen(base_path('LOCAL_BUSINESSES.csv'), 'wb');
fputcsv($out, ['ID', 'Industry', 'Business', 'City', 'Owner email', 'Access through UTC date', 'Fields', 'Items', 'Catalog URL', 'Checks'], ',', '"', '');
foreach ($verified as $line) {
    fputcsv($out,$line,',','"','');
}
fclose($out);
echo count($verified)." owners passed, $items products and $fieldCount fields verified.\n";
