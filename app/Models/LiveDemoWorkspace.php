<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveDemoWorkspace extends Model
{
    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
