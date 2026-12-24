<?php

namespace App\Models;

class AccessGrant extends BusinessModel
{
    protected function casts(): array
    {
        return ['previous_expiry' => 'immutable_datetime', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
