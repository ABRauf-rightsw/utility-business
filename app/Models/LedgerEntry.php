<?php

namespace App\Models;

use App\Services\LiveDemoCleanup;

class LedgerEntry extends BusinessModel
{
    public function account()
    {
        return $this->belongsTo(LedgerAccount::class, 'account_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reversal()
    {
        return $this->hasOne(self::class, 'reversal_of');
    }

    public function evidence()
    {
        return $this->hasOne(Attachment::class, 'ledger_entry_id')->whereKind('evidence');
    }

    protected static function booted(): void
    {
        parent::booted();
        static::deleting(fn ($entry) => abort_unless(LiveDemoCleanup::permits($entry), 403));
        static::updating(fn ($entry) => abort_if(array_diff(array_keys($entry->getDirty()), ['residual', 'updated_at']) !== [], 403));
    }

    public function status(string $today): string
    {
        return match (true) {
            $this->reversal_of !== null => 'Reversal',$this->reversal_exists => 'Reversed',
            $this->residual < 0 => 'Advance',$this->residual == 0 => 'Settled',
            $this->due_on && $this->due_on < $today => 'Overdue',$this->due_on === $today => 'Due today',
            $this->residual < $this->delta => 'Partial',default => 'Pending'
        };
    }
}
