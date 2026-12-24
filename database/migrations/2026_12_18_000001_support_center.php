<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->timestamps();
        });
        Schema::create('help_categories', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->string('name', 80);
            $t->string('description', 255)->nullable();
            $t->string('icon', 40)->default('life-buoy');
            $t->smallInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('help_articles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('help_category_id')->constrained()->restrictOnDelete();
            $t->string('slug', 120)->unique();
            $t->string('title', 150);
            $t->text('answer');
            $t->text('body')->nullable();
            $t->text('variations')->nullable();
            $t->text('keywords')->nullable();
            $t->boolean('is_faq')->default(false);
            $t->boolean('in_bot')->default(true);
            $t->boolean('suggested')->default(false);
            $t->smallInteger('position')->default(0);
            $t->string('seo_title', 70)->nullable();
            $t->string('seo_description', 170)->nullable();
            $t->boolean('noindex')->default(false);
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });
        // Anonymous assistant analytics. Never stores IP addresses, user IDs or raw contact details.
        Schema::create('bot_events', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 16);
            $t->string('question', 200)->nullable();
            $t->string('normalized', 200)->nullable()->index();
            $t->foreignId('help_article_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('answered')->default(false);
            $t->string('source', 16)->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('created_at')->index();
            $t->index(['kind', 'answered']);
        });
        Schema::create('seo_overrides', function (Blueprint $t) {
            $t->id();
            $t->string('path', 191)->unique();
            $t->string('title', 70)->nullable();
            $t->string('description', 170)->nullable();
            $t->string('og_title', 95)->nullable();
            $t->string('og_description', 200)->nullable();
            $t->string('og_image', 255)->nullable();
            $t->string('canonical', 255)->nullable();
            $t->boolean('noindex')->default(false);
            $t->timestamps();
        });

        DB::transaction(function () {
            $data = require database_path('data/help_center.php');
            $ids = [];
            foreach ($data['categories'] as $i => [$slug,$name,$description,$icon]) {
                $ids[$slug] = DB::table('help_categories')->insertGetId(compact('slug', 'name', 'description', 'icon') + ['position' => $i, 'created_at' => now(), 'updated_at' => now()]);
            }
            foreach ($data['articles'] as $i => [$category,$slug,$title,$answer,$body,$variations,$keywords,$faq,$suggested]) {
                DB::table('help_articles')->insert(['help_category_id' => $ids[$category], 'slug' => $slug, 'title' => $title, 'answer' => $answer, 'body' => $body, 'variations' => $variations, 'keywords' => $keywords, 'is_faq' => $faq, 'suggested' => $suggested, 'position' => $i, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
            }
            // New installations use DatabaseSeeder. On upgrades protect published edits and drafts.
            if (! DB::table('pages')->exists()) {
                return;
            }
            foreach (require database_path('data/public_pages_20261218.php') as $slug => [$title,$body]) {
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
        // Keep CMS page copy, including any subsequent owner edits.
        foreach (['seo_overrides', 'bot_events', 'help_articles', 'help_categories', 'site_settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
