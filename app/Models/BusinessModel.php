<?php

namespace App\Models;

use App\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BusinessModel extends Model
{
    protected static function booted(): void
    {
        static::addGlobalScope('tenant', fn (Builder $q) => $q->where($q->qualifyColumn('tenant_id'), app(TenantContext::class)->id()));
        static::creating(function ($row) {
            $row->tenant_id = app(TenantContext::class)->id();
        });
        $guard = function ($row) {
            abort_unless($row->getRawOriginal('tenant_id') == app(TenantContext::class)->id() && ! $row->isDirty('tenant_id'), 403);
        };
        static::updating($guard);
        static::deleting($guard);
    }
}
