<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// The support center migration skips pages whose timestamps changed, which also skipped a privacy page
// last changed by the 17 December content migration. Update it only while it still matches that shipped copy.
return new class extends Migration
{
    public function up(): void
    {
        [$oldTitle, $oldBody] = (require database_path('data/public_pages_20261217.php'))['privacy'];
        [$title, $body] = (require database_path('data/public_pages_20261218.php'))['privacy'];
        $page = DB::table('pages')->where('slug', 'privacy')->first();
        if ($page && $page->draft === null && $page->title === $oldTitle && str_replace("\r\n", "\n", $page->body) === $oldBody) {
            DB::table('pages')->where('slug', 'privacy')->update(['title' => $title, 'body' => $body, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // Content change only. Restore the earlier copy from a backup if needed.
    }
};
