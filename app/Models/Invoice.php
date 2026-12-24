<?php

namespace App\Models;

class Invoice extends BusinessModel
{
    public function items()
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    public function logo()
    {
        return $this->belongsTo(Attachment::class, 'logo_attachment_id')->where('kind', 'logo');
    }

    public function payments()
    {
        return $this->hasMany(InvoicePayment::class);
    }

    public function paymentLabel(string $today): string
    {
        return match (true) {
            $this->balance_minor === null => 'Unclassified',
            $this->balance_minor === 0 => 'Paid',
            $this->due_on < $today => 'Overdue',
            $this->balance_minor < $this->total_minor => 'Partial',
            default => 'Credit'
        };
    }

    public static function amount(int|string $minor): string
    {
        $digits = str_pad((string) $minor, 3, '0', STR_PAD_LEFT);

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', substr($digits, 0, -2)).'.'.substr($digits, -2);
    }
}
