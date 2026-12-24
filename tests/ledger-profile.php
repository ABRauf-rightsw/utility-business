<?php

// Dedicated disposable MySQL only. No application table is populated by this script.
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
$size = DB::selectOne("select data_length+index_length as bytes from information_schema.tables where table_schema=database() and table_name='scale_invoices'")->bytes;
if ($size < 1073741824) {
    throw new LogicException('Run -Scale to completion first.');
}
$times = [];
$checked = 0;
for ($id = 1; $id <= 120; $id++) {
    $start = hrtime(true);
    $base = DB::table('scale_invoices')->where('tenant_id', $id)->where('is_sample', false)->whereNotNull('due_on');
    $summary = (clone $base)->selectRaw('sum(balance_minor) as outstanding,sum(case when due_on < ? then balance_minor else 0 end) as overdue', ['2025-01-01'])->first();
    $page = $base->orderBy('due_on')->orderBy('id')->paginate(15, ['*'], 'page', 20);
    $times[] = (hrtime(true) - $start) / 1e6;
    if ($page->count() !== 15 || $page->total() * 75050 != $summary->outstanding || $summary->overdue > $summary->outstanding || $page->contains(fn ($r) => $r->tenant_id !== $id || $r->balance_minor !== 75050)) {
        throw new RuntimeException('Incorrect page');
    }
    $checked += $page->total();
}
if ($checked !== DB::table('scale_invoices')->whereNotNull('due_on')->count()) {
    throw new RuntimeException('Cross-tenant aggregate mismatch');
}
sort($times);
printf("allocated_bytes=%d tenant_sets=120 open_invoices=%d p50_ms=%.2f p95_ms=%.2f max_ms=%.2f peak_php_bytes=%d\n", $size, $checked, $times[59], $times[113], max($times), memory_get_peak_usage(true));
