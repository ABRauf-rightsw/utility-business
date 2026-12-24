<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    private const OLD = ['tenants' => 'logo', 'products' => 'image', 'posts' => 'cover'];

    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->unique(['tenant_id', 'id']));
        Schema::create('attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->nullable()->constrained();
            $t->unsignedBigInteger('product_id')->nullable();
            $t->foreignId('post_id')->nullable()->constrained();
            $t->string('kind', 16);
            // NULL marks a historical logo. Only one current image per owner.
            $t->boolean('active')->nullable()->default(true);
            $t->string('path')->unique();
            $t->string('mime', 60)->default('image/webp');
            $t->unsignedBigInteger('bytes')->nullable();
            $t->unsignedInteger('width')->nullable();
            $t->unsignedInteger('height')->nullable();
            $t->char('sha256', 64)->nullable();
            $t->timestamps();
            $t->unique(['tenant_id', 'id']);
            $t->unique(['tenant_id', 'product_id', 'active']);
            $t->unique(['post_id', 'active']);
            $t->string('slot', 64)->nullable()->unique();
            $t->foreign(['tenant_id', 'product_id'])->references(['tenant_id', 'id'])->on('products');
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE attachments ADD CONSTRAINT attachments_owner CHECK (
 (kind='logo' AND tenant_id IS NOT NULL AND product_id IS NULL AND post_id IS NULL) OR
 (kind='image' AND tenant_id IS NOT NULL AND product_id IS NOT NULL AND post_id IS NULL) OR
 (kind='cover' AND tenant_id IS NULL AND product_id IS NULL AND post_id IS NOT NULL))");
        }
        foreach (self::OLD as $table => $kind) {
            DB::table($table)->whereNotNull($kind)->chunkById(100, function ($rows) use ($kind) {
                foreach ($rows as $row) {
                    $path = $row->$kind;
                    $bytes = Storage::disk('local')->get($path);
                    $size = $bytes ? @getimagesizefromstring($bytes) : null;
                    DB::table('attachments')->insert([
                        'kind' => $kind, 'slot' => $kind.':'.$row->id, 'path' => $path,
                        'tenant_id' => $kind === 'logo' ? $row->id : ($row->tenant_id ?? null),
                        'product_id' => $kind === 'image' ? $row->id : null, 'post_id' => $kind === 'cover' ? $row->id : null,
                        'width' => $size[0] ?? null, 'height' => $size[1] ?? null, 'bytes' => $bytes ? strlen($bytes) : null,
                        'sha256' => $bytes ? hash('sha256', $bytes) : null, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            });
        }
        foreach (self::OLD as $table => $kind) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($kind));
        }
    }

    public function down(): void
    {
        foreach (self::OLD as $table => $kind) {
            Schema::table($table, fn (Blueprint $t) => $t->string($kind)->nullable());
            DB::table('attachments')->where('active', true)->where('kind', $kind)->chunkById(100, function ($rows) use ($kind, $table) {
                foreach ($rows as $row) {
                    DB::table($table)->where('id', $row->product_id ?? $row->post_id ?? $row->tenant_id)->update([$kind => $row->path]);
                }
            });
        }
        Schema::dropIfExists('attachments');
        Schema::table('products', fn (Blueprint $t) => $t->dropUnique(['tenant_id', 'id']));
    }
};
