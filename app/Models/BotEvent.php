<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

// Anonymous assistant analytics. Kept for 90 days, then pruned by the scheduler.
class BotEvent extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    public const RETENTION_DAYS = 90;

    protected function casts(): array
    {
        return ['answered' => 'boolean', 'resolved_at' => 'datetime'];
    }

    public function article()
    {
        return $this->belongsTo(HelpArticle::class, 'help_article_id');
    }

    public function prunable()
    {
        return static::where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
