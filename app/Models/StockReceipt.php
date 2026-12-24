<?php

namespace App\Models;

class StockReceipt extends BusinessModel
{
    public function movements()
    {
        return $this->hasMany(StockMovement::class, 'receipt_id')->orderBy('id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function number(): string
    {
        return 'GR-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
