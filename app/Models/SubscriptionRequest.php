<?php

namespace App\Models;

use Illuminate\Support\Facades\Gate;

class SubscriptionRequest extends BusinessModel
{
    protected $hidden = ['reference', 'destination', 'reference_key'];

    protected function casts(): array
    {
        return ['reference' => 'encrypted', 'destination' => 'encrypted', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime'];
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public static function queue()
    {
        Gate::authorize('billing');

        return static::withoutGlobalScope('tenant');
    }
}
