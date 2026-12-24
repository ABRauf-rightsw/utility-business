<?php

namespace App\Models;

class LedgerAccount extends BusinessModel
{
    public function entries()
    {
        return $this->hasMany(LedgerEntry::class, 'account_id');
    }

    public function reminders()
    {
        return $this->hasMany(LedgerReminder::class, 'account_id');
    }

    public function nextDue()
    {
        return $this->entries()->where('residual', '>', 0)->min('due_on');
    }

    protected static function booted(): void
    {
        parent::booted();
        static::deleting(fn () => abort(403));
    }
}
