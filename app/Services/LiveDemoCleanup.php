<?php

namespace App\Services;

use App\Models\AccessGrant;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\BusinessModel;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoicePayment;
use App\Models\LedgerAccount;
use App\Models\LedgerAllocation;
use App\Models\LedgerEntry;
use App\Models\LedgerReminder;
use App\Models\LiveDemoWorkspace;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductField;
use App\Models\SeededBusiness;
use App\Models\StockMovement;
use App\Models\StockReceipt;
use App\Models\SubscriptionRequest;
use App\Models\Tenant;
use App\Models\User;
use App\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class LiveDemoCleanup
{
    private static ?BusinessModel $deleting = null;

    public static function permits(BusinessModel $model): bool
    {
        return app()->runningInConsole() && self::$deleting === $model;
    }

    public function remove(LiveDemoWorkspace|SeededBusiness $marker): void
    {
        if (! app()->runningInConsole()) {
            throw new RuntimeException('CLI only.');
        }
        $context = app(TenantContext::class);
        try {
            DB::transaction(function () use ($context, $marker) {
                $demo = $marker::lockForUpdate()->findOrFail($marker->getKey());
                $owner = User::lockForUpdate()->findOrFail($demo->user_id);
                $tenant = Tenant::lockForUpdate()->findOrFail($demo->tenant_id);
                $member = Membership::whereTenantId($tenant->id)->lockForUpdate()->sole();
                if (! str_ends_with($owner->email, '@example.invalid') || $owner->platform_role !== null
                    || $member->role !== 'owner' || $member->user_id !== $owner->id
                    || Membership::whereUserId($owner->id)->where('tenant_id', '<>', $tenant->id)->exists()) {
                    throw new RuntimeException('Ownership changed. Review memberships before cleanup.');
                }
                $context->resolveBilling($owner->id, $tenant->id);
                if (SubscriptionRequest::exists()) {
                    throw new RuntimeException('Business has billing records. Review them before cleanup.');
                }
                $this->attachments($tenant, true);
                foreach ([LedgerReminder::class, LedgerAllocation::class, LedgerEntry::class, LedgerAccount::class, StockMovement::class, StockReceipt::class, InvoicePayment::class, InvoiceItem::class, Invoice::class] as $model) {
                    $query = $model::query();
                    if ($model === InvoicePayment::class) {
                        $query->withoutGlobalScope('confirmed');
                    }
                    foreach ($query->lazyByIdDesc(100) as $record) {
                        try {
                            self::$deleting = $record;
                            $record->delete();
                        } finally {
                            self::$deleting = null;
                        }
                    }
                }
                $this->attachments($tenant, false);
                foreach (Product::withTrashed()->lazyById() as $product) {
                    $product->forceDelete();
                }
                foreach ([ProductField::class, Activity::class, AccessGrant::class] as $model) {
                    foreach ($model::lazyById() as $row) {
                        $row->delete();
                    }
                }
                // Catalog snapshots have no Eloquent model.
                foreach (DB::table('catalog_versions')->where('tenant_id', $tenant->id)->pluck('id') as $id) {
                    DB::table('catalog_versions')->where('tenant_id', $tenant->id)->where('id', $id)->delete();
                }
                $member->delete();
                $demo->delete();
                $tenant->delete();
                if (! Membership::whereUserId($owner->id)->exists()) {
                    Password::deleteToken($owner);
                    $owner->delete();
                }
            });
        } finally {
            $context->clear();
        }
    }

    private function attachments(Tenant $tenant, bool $evidence): void
    {
        $rows = Attachment::whereTenantId($tenant->id)->where('kind', $evidence ? '=' : '!=', 'evidence');
        foreach ($rows->lazyById() as $row) {
            $path = $row->path;
            if (! preg_match('#^tenants/'.$tenant->id.'/(logo|image|evidence)/[a-f0-9-]{36}\.webp$#D', $path)) {
                throw new RuntimeException('Unexpected demo file path.');
            }
            $row->delete();
            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        }
    }
}
