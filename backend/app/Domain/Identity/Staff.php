<?php

namespace App\Domain\Identity;

use App\Models\Admin;

/** Which staff role can open which part of admin. Super admin can do everything. */
class Staff
{
    public const ROLES = [
        'super_admin' => 'Super admin', 'ops_manager' => 'Ops manager', 'catalog_manager' => 'Catalog manager', 'quote_executive' => 'Quote executive', 'packer' => 'Packer',
        'delivery_manager' => 'Delivery manager', 'rider' => 'Rider', 'support_agent' => 'Support agent', 'finance' => 'Finance', 'pandit_relations' => 'Pandit relations', 'jyotish_handler' => 'Jyotish / lead handler',
    ];

    private const VIEW = [
        'orders' => ['ops_manager', 'packer', 'delivery_manager', 'support_agent', 'finance'],
        'quotes' => ['ops_manager', 'quote_executive'],
        'catalog' => ['catalog_manager', 'ops_manager', 'quote_executive'],
        'stock' => ['catalog_manager', 'ops_manager', 'packer'],
        'deliveries' => ['ops_manager', 'delivery_manager'],
        'zones' => ['ops_manager', 'delivery_manager'],
        'settlements' => ['delivery_manager', 'finance'],
        'pandits' => ['pandit_relations', 'ops_manager', 'finance'],
        'points' => ['pandit_relations', 'finance'],
        'leads' => ['support_agent', 'jyotish_handler', 'pandit_relations', 'ops_manager'],
        'tickets' => ['support_agent', 'ops_manager'],
        'refunds' => ['finance', 'ops_manager'],
        'reports' => ['finance', 'ops_manager'],
        'content' => ['catalog_manager', 'ops_manager'],
        'customers' => ['support_agent', 'ops_manager'],
        'rules' => [], 'staff' => [], 'audit' => ['finance'],
    ];

    private const EDIT = [
        'orders' => ['ops_manager', 'packer', 'delivery_manager'],
        'cancel_order' => ['ops_manager', 'support_agent'],
        'quotes' => ['ops_manager', 'quote_executive'],
        'catalog' => ['catalog_manager'],
        'stock' => ['catalog_manager', 'ops_manager'],
        'deliveries' => ['ops_manager', 'delivery_manager'],
        'zones' => ['ops_manager', 'delivery_manager'],
        'settlements' => ['delivery_manager', 'finance'],
        'pandits' => ['pandit_relations'],
        'points' => ['pandit_relations', 'finance'],
        'approve_points' => ['finance'],
        'leads' => ['support_agent', 'jyotish_handler', 'pandit_relations', 'ops_manager'],
        'tickets' => ['support_agent', 'ops_manager'],
        'refunds' => ['finance', 'ops_manager'],
        'approve_refunds' => ['finance'],
        'content' => ['catalog_manager', 'ops_manager'],
        'customers' => [], 'rules' => [], 'staff' => [], 'audit' => [],
    ];

    public static function can(?Admin $a, string $area, bool $edit = false): bool
    {
        return $a && ($a->hasRole('super_admin') || $a->hasAnyRole(($edit ? self::EDIT : self::VIEW)[$area] ?? ['none']));
    }
}
