<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAccount extends Model
{
    protected $hidden = ['number', 'title'];

    protected function casts(): array
    {
        return ['number' => 'encrypted', 'title' => 'encrypted', 'active' => 'boolean'];
    }

    public function destination(): string
    {
        return $this->provider.' · '.$this->title.' · '.$this->number;
    }

    public function option(): string
    {
        return $this->id.'-'.hash_hmac('sha256', $this->destination(), config('app.key'));
    }
}
