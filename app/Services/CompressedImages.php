<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\LedgerEntry;
use App\Models\Post;
use App\Models\Product;
use App\Models\Tenant;
use App\TenantContext;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompressedImages
{
    public const RULE = 'nullable|file|max:8192|mimes:jpeg,jpg,png,webp';

    public function replace(?UploadedFile $file, string $key, callable $save): void
    {
        $bytes = $file ? $this->encode($file, $key) : null;
        $path = null;
        try {
            $obsolete = DB::transaction(function () use ($save, $bytes, $key, &$path) {
                $owner = $save();
                if (! $bytes) {
                    return null;
                }
                $kind = match ($owner::class) {
                    Tenant::class => 'logo',Product::class => 'image',Post::class => 'cover',LedgerEntry::class => 'evidence'
                };
                if ($key !== $kind || ! $owner->exists) {
                    throw new \LogicException('Invalid attachment owner');
                }
                $tenantId = match ($kind) {
                    'cover' => null,'logo' => $owner->id,'image','evidence' => $owner->tenant_id
                };
                if ($tenantId !== null && $tenantId !== app(TenantContext::class)->id()) {
                    abort(403);
                }
                $slot = $kind.':'.$owner->id;
                $old = Attachment::where('slot', $slot)->lockForUpdate()->first();
                $obsolete = null;
                if ($old && $kind === 'evidence') {
                    abort(409);
                } if ($old) {
                    if ($kind === 'logo' && DB::table('invoices')->where('tenant_id', $tenantId)->where('logo_attachment_id', $old->id)->exists()) {
                        $old->active = null;
                        $old->slot = null;
                        $old->save();
                    } else {
                        $obsolete = $old->path;
                        $old->delete();
                    }
                }
                $folder = $tenantId === null ? 'blog' : 'tenants/'.$tenantId.'/'.$kind;
                $path = $folder.'/'.Str::uuid().'.webp';
                if (! Storage::disk('local')->put($path, $bytes, 'private')) {
                    throw new \RuntimeException('Unable to store image.');
                }
                $attachment = new Attachment;
                if ($kind === 'evidence') {
                    $attachment->ledger_entry_id = $owner->id;
                }
                $attachment->kind = $kind;
                $attachment->slot = $slot;
                $attachment->tenant_id = $tenantId;
                $attachment->post_id = $kind === 'cover' ? $owner->id : null;
                $attachment->product_id = $kind === 'image' ? $owner->id : null;
                $attachment->path = $path;
                $attachment->bytes = strlen($bytes);
                $size = getimagesizefromstring($bytes);
                $attachment->width = $size[0];
                $attachment->height = $size[1];
                $attachment->sha256 = hash('sha256', $bytes);
                $attachment->save();

                return $obsolete;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        if ($obsolete) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($obsolete));
        }
    }

    private function encode(UploadedFile $file, string $key): string
    {
        $error = fn () => ValidationException::withMessages([$key => 'Use a valid JPG, PNG or WebP up to 8 MB and 16 megapixels.']);
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 16000000 || max($info[0], $info[1]) > 10000) {
            throw $error();
        }
        $src = @imagecreatefromstring($file->get());
        if (! $src) {
            throw $error();
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $orientation = @exif_read_data($file->getRealPath())['Orientation'] ?? 1;
            if (in_array($orientation, [2, 4, 5, 7])) {
                imageflip($src, IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3,4 => 180,5,8 => 90,6,7 => -90,default => 0
            };
            if ($angle) {
                $src = imagerotate($src, $angle, 0);
            }
        }
        $limit = match ($key) {
            'logo' => 400,'cover' => 1440,default => 1200
        };
        $width = imagesx($src);
        $height = imagesy($src);
        do {
            $ratio = min(1, $limit / max($width, $height));
            $w = max(1, (int) round($width * $ratio));
            $h = max(1, (int) round($height * $ratio));
            $output = imagecreatetruecolor($w, $h);
            imagealphablending($output, false);
            imagesavealpha($output, true);
            imagecopyresampled($output, $src, 0, 0, 0, 0, $w, $h, $width, $height);
            foreach ([72, 58, 45] as $quality) {
                ob_start();
                try {
                    $ok = imagewebp($output, null, $quality);
                    $bytes = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
                if (! $ok || ! $bytes) {
                    throw $error();
                }
                if (strlen($bytes) <= ($key === 'logo' ? 65536 : 245760)) {
                    return $bytes;
                }
            }
            $limit = (int) ($limit * 0.75);
        } while ($limit >= 100);
        throw $error();
    }

    public function serve(?Attachment $attachment)
    {
        abort_unless($attachment, 404);
        if ($attachment->tenant_id !== null) {
            abort_unless($attachment->tenant_id === app(TenantContext::class)->id(), 404);
        }
        $path = $attachment->path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'image.webp', ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }
}
