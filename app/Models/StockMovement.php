<?php

namespace App\Models;

class StockMovement extends BusinessModel
{
    public function receipt()
    {
        return $this->belongsTo(StockReceipt::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
