<?php

namespace App\Models;

class InvoicePayment extends BusinessModel
{
    public const METHODS = ['cash' => 'Cash', 'easypaisa' => 'EasyPaisa', 'jazzcash' => 'JazzCash', 'bank' => 'Bank / Raast', 'card' => 'Card', 'cheque' => 'Cheque', 'other' => 'Other'];

    protected static function booted(): void
    {
        parent::booted();
        static::addGlobalScope('confirmed', fn ($q) => $q->whereNull('invoice_payments.reversed_at'));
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
