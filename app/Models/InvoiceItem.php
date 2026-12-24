<?php

namespace App\Models;

class InvoiceItem extends BusinessModel
{
    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
