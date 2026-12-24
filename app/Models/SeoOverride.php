<?php

namespace App\Models;

use App\Services\SeoMeta;
use Illuminate\Database\Eloquent\Model;

class SeoOverride extends Model
{
    protected $fillable = ['path', 'title', 'description', 'og_title', 'og_description', 'og_image', 'canonical', 'noindex'];

    protected function casts(): array
    {
        return ['noindex' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SeoMeta::flush());
        static::deleted(fn () => SeoMeta::flush());
    }
}
