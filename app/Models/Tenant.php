<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    protected function casts(): array
    {
        return ['ledger_preferences' => 'array', 'ledger_access' => 'array', 'catalog' => 'array', 'expires_at' => 'immutable_datetime'];
    }

    public function available(): bool
    {
        return $this->status === 'active' && $this->expires_at?->isFuture();
    }

    public function state(): string
    {
        return $this->status === 'active' && ! $this->available() ? 'expired' : $this->status;
    }

    public function logo()
    {
        return $this->hasOne(Attachment::class, 'tenant_id')->where('kind', 'logo')->where('active', true);
    }
}
