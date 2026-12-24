<?php

use App\Models\Attachment;
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductField;
use App\Services\CompressedImages;
use App\Services\IssueInvoice;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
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
$images = app(CompressedImages::class);
$pipe = popen('node tests/artwork.cjs', 'rb');
$store = function ($owner, $key) use ($pipe, $images) {
    $input = fgets($pipe);
    if (! $input || ! ($png = base64_decode(trim($input), true)) || ! str_starts_with($png, "\x89PNG")) {
        throw new RuntimeException('Image stream interrupted.');
    }
    if (! $owner || $owner->{$key}) {
        return;
    }
    $temp = tmpfile();
    try {
        fwrite($temp, $png);
        $upload = new UploadedFile(stream_get_meta_data($temp)['uri'], 'sample.png', 'image/png', null, true);
        $images->replace($upload, $key, function () use ($owner, $key) {
            $locked = $owner->newQuery()->lockForUpdate()->findOrFail($owner->id);
            if ($locked->{$key}) {
                throw new LogicException('Existing image detected.');
            }

            return $locked;
        });
    } finally {
        fclose($temp);
    }
};
$count = 0;
foreach (glob(__DIR__.'/Fixtures/market-*.json') as $source) {
    foreach (json_decode(file_get_contents($source), true, flags: JSON_THROW_ON_ERROR) as $row) {
        $email = Str::slug($row['industry']).'@market.test';
        $member = Membership::with('user', 'tenant')->whereRole('owner')->whereHas('user', fn ($q) => $q->whereEmail($email))->sole();
        if ($member->tenant->industry !== $row['industry']) {
            throw new LogicException('Unexpected industry');
        }
        Auth::setUser($member->user);
        $context->resolve($member->user_id, $member->tenant_id);
        try {
            $tenant = $member->tenant;
            $store($tenant, 'logo');
            $products = Product::with('image')->whereIn('name', array_column($row['products'], 0))->get()->keyBy('name');
            $priceField = ProductField::where('type', 'money')->ordered()->first()?->key();
            $lines = [];
            foreach ($row['products'] as $index => $details) {
                $product = $products->get($details[0]);
                $store($product, 'image');
                if ($product && isset($product->attributes[$priceField]) && $index < 2) {
                    $lines[] = ['product_id' => $product->id, 'quantity' => $index + 1, 'price' => $product->attributes[$priceField]];
                }
            }
            if ($lines && ! Invoice::where('is_sample', true)->exists()) {
                app(IssueInvoice::class)->issue(['request_key' => (string) Str::uuid(), 'customer' => 'Example customer', 'items' => $lines], true);
            }
            $count++;
            if ($count % 20 === 0) {
                echo "Processed $count businesses\n";
            }
        } finally {
            $context->clear();
            Auth::forgetGuards();
        }
    }
}
foreach (['clean-product-list', 'choosing-product-fields', 'photo-tips'] as $slug) {
    $store(Post::whereSlug($slug)->first(), 'cover');
}
if (pclose($pipe) !== 0) {
    throw new RuntimeException('Renderer failed.');
}
$verified = 0;
foreach (Attachment::cursor() as $a) {
    $bytes = Storage::disk('local')->get($a->path);
    $info = $bytes ? getimagesizefromstring($bytes) : null;
    if (! $info || $info[2] !== IMAGETYPE_WEBP || $info[0] !== $a->width || $info[1] !== $a->height || strlen($bytes) !== $a->bytes || $a->bytes > ($a->kind === 'logo' ? 65536 : 245760) || hash('sha256', $bytes) !== $a->sha256) {
        throw new RuntimeException('Invalid attachment '.$a->id);
    }
    $verified++;
}
echo "Verified $verified WebP attachments.\n";
