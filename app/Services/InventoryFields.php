<?php

namespace App\Services;

class InventoryFields
{
    // Only assign a role during provisioning or creation. IDs and roles survive renames.
    public static function role(string $label, string $type): ?string
    {
        $label = strtolower(trim($label));

        return match (true) {
            in_array($label, Inventory::STOCK, true) && in_array($type, ['number', 'integer', 'text'], true) => 'stock',
            in_array($label, Inventory::UNIT, true) && in_array($type, ['text', 'select'], true) => 'unit',
            in_array($label, ['minimum stock', 'reorder at', 'reorder level', 'low stock threshold'], true) && in_array($type, ['number', 'integer'], true) => 'minimum',
            in_array($label, ['expiry date', 'expiration date', 'best before', 'expiry'], true) && $type === 'date' => 'expiry',
            default => null
        };
    }
}
