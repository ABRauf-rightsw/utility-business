<?php

use App\Models\LedgerAccount;
use App\Models\Membership;
use App\Services\LedgerDocuments;
use App\Services\LedgerReports;
use App\TenantContext;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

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
        $book = new LedgerReports($m->tenant);
        $docs = app(LedgerDocuments::class);
        $sides = ['customer', 'vendor'];
        $reports = [];
        foreach (array_keys(LedgerReports::VIEWS) as $view) {
            $reports[] = $book->report(['view' => $view, 'day' => '2026-12-05'], $sides);
        }
        foreach ($sides as $side) {
            $a = LedgerAccount::whereSide($side)->where('name', 'like', 'Practice · %')->oldest('id')->firstOrFail();
            $reports[] = $book->report([], $sides, $a);
            $reports[] = $book->report([], $sides, $a, $a->entries()->whereKind('payment')->firstOrFail());
        }
        foreach ($reports as $report) {
            foreach (['pdf', 'xlsx', 'print'] as $format) {
                $res = $docs->make($book, $report, $format);
                if ($format === 'xlsx') {
                    $path = $res->getFile()->getPathname();
                    $z = new ZipArchive;
                    if ($z->open($path) !== true || ! str_contains($z->getFromName('xl/worksheets/sheet1.xml'), '<sheetData')) {
                        throw new RuntimeException('Invalid workbook');
                    }
                    $z->close();
                    unlink($path);
                } elseif ($format === 'pdf') {
                    if (! str_starts_with($res->getContent(), '%PDF') || ! str_contains($res->getContent(), '%%EOF')) {
                        throw new RuntimeException('Invalid PDF');
                    }
                } else {
                    if (! str_contains($res->getContent(), '<table>')) {
                        throw new RuntimeException('Missing table');
                    }
                }
            }
        }
        echo $market.' checked '.count($reports)." PDF, XLSX and print sets\n";
    } finally {
        $context->clear();
        Auth::forgetGuards();
    }
}
