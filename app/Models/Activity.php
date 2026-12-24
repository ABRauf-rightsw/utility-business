<?php

namespace App\Models;

class Activity extends BusinessModel
{
    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
