<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Shared platform and tenant metadata. Resolve files through an authorized parent only.
class Attachment extends Model
{
    protected $hidden = ['path', 'sha256'];
}
