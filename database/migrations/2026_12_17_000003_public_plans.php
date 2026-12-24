<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $t) {
            $t->id();
            $t->string('name', 60);
            $t->unsignedSmallInteger('months')->unique();
            $t->char('currency', 3);
            $t->unsignedBigInteger('price_minor');
            $t->boolean('active')->default(true);
            $t->timestamps();
        });
        DB::transaction(function () {
            foreach ([['Monthly', 1, 100000], ['Six months', 6, 500000], ['Annual', 12, 800000]] as [$name,$months,$amount]) {
                DB::table('subscription_plans')->insert(['name' => $name, 'months' => $months, 'currency' => 'PKR', 'price_minor' => $amount, 'created_at' => now(), 'updated_at' => now()]);
            }
            // New installations use DatabaseSeeder. On upgrades protect published edits and drafts.
            if (! DB::table('pages')->exists()) {
                return;
            }
            foreach (require database_path('data/public_pages_20261217.php') as $slug => [$title,$body]) {
                $page = DB::table('pages')->whereSlug($slug)->lockForUpdate()->first();
                if (! $page) {
                    DB::table('pages')->insert(compact('slug', 'title', 'body') + ['created_at' => now(), 'updated_at' => now()]);
                } elseif ($page->draft === null && $page->created_at === $page->updated_at) {
                    DB::table('pages')->whereSlug($slug)->update(compact('title', 'body') + ['updated_at' => now()]);
                }
            }
        });
    }

    public function down(): void
    {
        // Keep CMS content, including any subsequent owner edits.
        Schema::dropIfExists('subscription_plans');
    }
};
