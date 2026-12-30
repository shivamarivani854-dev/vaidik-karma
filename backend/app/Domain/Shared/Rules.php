<?php

namespace App\Domain\Shared;

use App\Models\Admin;
use App\Models\RuleVersion;

/**
 * Every business number lives here and is edited from admin.
 * A change creates a new version. Orders keep the version they were priced with.
 */
class Rules
{
    public const DEFAULTS = [
        'discount_rate_bp' => 1000,        // 10%
        'discount_cap_paise' => 30000,
        'discount_min_order_paise' => 29900,
        'points_silver_bp' => 300,
        'points_gold_bp' => 500,
        'points_platinum_bp' => 700,
        'tier_gold_orders' => 10,          // delivered referred orders in 90 days
        'tier_platinum_orders' => 30,
        'points_expiry_months' => 12,
        'points_release_hours' => 48,
        'remember_pandit_days' => 90,
        'cod_limit_paise' => 200000,
        'cod_fee_paise' => 2000,
        'cod_max_refusals' => 2,
        'puja_buffer_minutes' => 120,
        'same_day_lead_minutes' => 180,
        'perishable_cutoff_hour' => 21,
        'perishable_same_day_from_hour' => 12,
        'payment_timeout_minutes' => 30,
        'issue_window_hours' => 24,
        'refund_approval_above_paise' => 200000,
        'quote_minutes' => 30,
        'quote_valid_hours' => 24,
        'quote_puja_gap_hours' => 3,
        'free_service_limit' => 2,
        'benefit_alert_paise' => 1500000,
        'benefit_limit_paise' => 2000000,
    ];

    public static function version(): RuleVersion
    {
        return RuleVersion::query()->latest('id')->first() ?? RuleVersion::create(['rules' => self::DEFAULTS, 'reason' => 'Defaults from the plan']);
    }

    public static function all(): array
    {
        return [...self::DEFAULTS, ...self::version()->rules];
    }

    public static function get(string $key): int
    {
        return (int) self::all()[$key];
    }

    public static function change(array $changes, ?Admin $by, string $reason): RuleVersion
    {
        $before = self::all();
        $after = array_map('intval', [...$before, ...array_intersect_key($changes, self::DEFAULTS)]);
        $version = RuleVersion::create(['rules' => $after, 'created_by' => $by?->id, 'reason' => $reason]);
        Audit::log('rules.changed', $version, array_diff_assoc($before, $after), array_diff_assoc($after, $before), $reason, $by);

        return $version;
    }
}
