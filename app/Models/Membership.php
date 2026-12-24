<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    public const ABILITIES = [
        'ledgerDashboard' => 'View Digital Khata overview',
        'ledgerCustomer' => 'View customer accounts',
        'ledgerVendor' => 'View vendor accounts',
        'openCustomer' => 'Open customer accounts',
        'openVendor' => 'Open vendor accounts',
        'creditCustomer' => 'Record customer Udhaar',
        'creditVendor' => 'Record vendor purchases',
        'payCustomer' => 'Receive customer Jama',
        'payVendor' => 'Make vendor payments',
        'ledgerAdjust' => 'Adjust balances and record returns',
        'ledgerReverse' => 'Reverse ledger entries',
        'ledgerReports' => 'View Khata reports',
        'ledgerExport' => 'Download Khata documents',
        'ledgerRemind' => 'Initiate WhatsApp reminders',
        'ledgerSettings' => 'Manage Khata settings and credit limits',
        'ledgerArchive' => 'Archive and restore accounts',
        'ledgerOverride' => 'Override credit limits with a reason',
        'viewInvoices' => 'View and print invoices',
        'collectPayments' => 'Manage customer credit and record payments',
        'issueInvoices' => 'Issue invoices and deduct stock',
        'receiveStock' => 'Receive deliveries and view supplier receipts',
        'viewProducts' => 'View products and stock history',
        'createProducts' => 'Add products, including new invoice items',
        'updateProducts' => 'Edit products and adjust stock',
        'deleteProducts' => 'Delete products',
        'viewSales' => 'View dashboard charts and sales reports',
        'viewActivity' => 'Read activity logs',
    ];

    protected function casts(): array
    {
        return ['permissions' => 'array', 'enabled' => 'boolean', 'owner_provisioned' => 'boolean'];
    }

    public function allows(string $ability): bool
    {
        if (! $this->enabled || ! isset(self::ABILITIES[$ability])) {
            return false;
        }
        if ($this->role === 'owner') {
            return true;
        }
        if ($this->role !== 'employee') {
            return false;
        }
        $grants = $this->permissions ?? [];

        return in_array($ability, $grants, true) || match ($ability) {
            'viewInvoices' => in_array('issueInvoices', $grants, true) || in_array('collectPayments', $grants, true),
            'viewProducts' => count(array_intersect(['createProducts', 'updateProducts', 'deleteProducts', 'receiveStock'], $grants)) > 0,
            default => false
        };
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
