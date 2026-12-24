<?php

// Dedicated disposable MySQL only. No application table is populated by this script.
use App\Models\Invoice;
use App\Models\Membership;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = DB::connection();
if (! $app->environment('testing') || $db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== 'utility_businesses_test' || $db->getConfig('host') !== '127.0.0.1' || $db->getConfig('username') !== 'utility_tests') {
    throw new LogicException('Only disposable MySQL is supported.');
}
if (disk_free_space(base_path()) < 5 * 1024 ** 3) {
    throw new LogicException('Insufficient scratch space.');
}
DB::disableQueryLog();
DB::statement('SET SESSION information_schema_stats_expiry=0');
DB::statement('CREATE TABLE IF NOT EXISTS scale_invoices LIKE invoices');
$measure = function () {
    DB::select('analyze table scale_invoices');

    return (int) DB::selectOne("select data_length+index_length as bytes from information_schema.tables where table_schema=database() and table_name='scale_invoices'")->bytes;
};
$size = $measure();
$offset = (int) DB::table('scale_invoices')->max('id');
while ($size < 1073741824 && $offset < 2500000) {
    for ($i = 0; $i < 10; $i++) {
        DB::statement("INSERT INTO scale_invoices (id,tenant_id,user_id,number,request_key,issued_on,customer,customer_phone,business_name,business_phone,business_city,business_address,business_email,footer,currency,total_minor,due_on,balance_minor,created_at,updated_at)
select k,t,t,concat('INV-',k),lpad(k,36,'0'),date_add('2024-01-01', interval mod(k,730) day),concat('Practice buyer ',k),'00000000000',concat('Synthetic retail outlet ',t),'00000000000','Multan','Unit 17, Main Wholesale Market, Training Road, Model Town','demo@example.test','Thank you for shopping with us. Please retain this receipt for your records and quote the invoice number when contacting the sales desk.','PKR',125050,if(mod(k,7)=0,date_add('2024-01-08', interval mod(k,730) day),null),if(mod(k,7)=0,75050,0),now(),now()
from (select n+? as k,1+mod(n+?,120) as t from (with recursive seq as (select 1 r union all select r+1 from seq where r<1000) select (d*1000+r) as n from (select 0 d union all select 1 union all select 2 union all select 3 union all select 4 union all select 5 union all select 6 union all select 7 union all select 8 union all select 9) digits cross join seq) batch_rows) s order by k", [$offset, $offset]);
        $offset += 10000;
    }
    $size = $measure();
    echo "rows=$offset allocated_bytes=$size\n";
}
if ($size < 1073741824) {
    throw new LogicException('Size target not reached.');
}
$user = User::factory()->create();
$tenant = new Tenant;
$tenant->name = 'Load test';
$tenant->industry = 'Retail';
$tenant->phone = '00000000000';
$tenant->city = 'Multan';
$tenant->status = 'active';
$tenant->expires_at = now()->addDay();
$tenant->save();
$member = new Membership;
$member->tenant_id = $tenant->id;
$member->user_id = $user->id;
$member->role = 'owner';
$member->save();
app(TenantContext::class)->resolve($user->id, $tenant->id);
$start = hrtime(true);
$q = (new Invoice)->setTable('scale_invoices')->newQuery()->whereIsSample(false)->whereNotNull('due_on');
$sum = (clone $q)->sum('balance_minor');
$page = (clone $q)->orderBy('due_on')->orderBy('id')->paginate(15, ['*'], 'page', 20);
$elapsed = (hrtime(true) - $start) / 1e6;
if ($page->count() !== 15 || $page->total() * 75050 != $sum || $page->contains(fn ($r) => $r->tenant_id !== $tenant->id)) {
    throw new LogicException('Mismatch');
}
$plan = DB::selectOne('explain '.$q->orderBy('due_on')->orderBy('id')->limit(15)->toSql(), $q->getBindings());
echo "page=20 index={$plan->key} open={$page->total()} aggregate_count_page_ms=$elapsed peak_php_bytes=".memory_get_peak_usage(true)."\n";
