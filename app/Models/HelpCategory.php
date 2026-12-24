<?php

namespace App\Models;

use App\Services\SupportBot;
use Illuminate\Database\Eloquent\Model;

// Platform-wide help content. Not tenant data.
class HelpCategory extends Model
{
    protected $fillable = ['slug', 'name', 'description', 'icon', 'position'];

    protected static function booted(): void
    {
        static::saved(fn () => SupportBot::flush());
        static::deleted(fn () => SupportBot::flush());
    }

    public function articles()
    {
        return $this->hasMany(HelpArticle::class)->orderBy('position')->orderBy('id');
    }

    public function url(): string
    {
        return '/help/'.$this->slug;
    }
}
