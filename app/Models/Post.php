<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    public function scopePublished($query)
    {
        return $query->where('published_at', '<=', now());
    }

    public function cover()
    {
        return $this->hasOne(Attachment::class, 'post_id')->where('kind', 'cover')->where('active', true);
    }
}
