<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LedgerConfig extends Model
{
    protected $table = 'ledger_config';

    protected $casts = ['rules' => 'array'];
}
