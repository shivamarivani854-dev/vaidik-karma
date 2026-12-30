<?php

namespace App\Domain\Pricing;

use App\Domain\Shared\Money;

/**
 * Pure arithmetic: no database, no clock. All amounts are integer paise and GST-inclusive.
 * Each line: qty, price_paise, mrp_paise, discount_bp (0 if not discountable), points_bp.
 */
class PriceCalculator
{
    public static function calculate(array $lines, array $o, array $rules): array
    {
        $o += ['has_pandit' => false, 'delivery_fee_paise' => 0, 'free_above_paise' => PHP_INT_MAX, 'cod' => false, 'points_to_use' => 0, 'multiplier' => 1];

        $gross = $raw = [];
        $mrp = 0;
        foreach ($lines as $k => $l) {
            $gross[$k] = $l['qty'] * $l['price_paise'];
            $mrp += $l['qty'] * $l['mrp_paise'];
            $raw[$k] = intdiv($gross[$k] * $l['discount_bp'], 10000);
        }
        $subtotal = array_sum($gross);

        $eligible = $o['has_pandit'] && $subtotal >= $rules['discount_min_order_paise'];
        $wanted = $eligible ? array_sum($raw) : 0;
        $discount = min($wanted, $rules['discount_cap_paise']);
        $share = $discount === $wanted && $eligible ? $raw : Money::split($discount, $raw);

        $out = [];
        $points = 0;
        foreach ($lines as $k => $l) {
            $net = $gross[$k] - ($share[$k] ?? 0);
            $out[$k] = ['discount_paise' => $share[$k] ?? 0, 'line_total_paise' => $net];
            $points += $net * $l['points_bp'];
        }
        $net = $subtotal - $discount;

        $delivery = $subtotal >= $o['free_above_paise'] ? 0 : $o['delivery_fee_paise'];
        $codFee = $o['cod'] ? $rules['cod_fee_paise'] : 0;
        // Points cover item value only. Delivery and the COD charge are paid in money.
        $pointsPaise = min($o['points_to_use'] * 100, intdiv($net, 100) * 100);

        // points_bp is basis points of rupees: paise × bp ÷ 10,000 ÷ 100, rounded down to whole points.
        $earned = $o['has_pandit'] ? (int) floor(intdiv($points, 1000000) * $o['multiplier']) : 0;

        return [
            'lines' => $out,
            'mrp_total_paise' => $mrp,
            'subtotal_paise' => $subtotal,
            'discount_paise' => $discount,
            'discount_capped' => $discount < $wanted,
            'delivery_fee_paise' => $delivery,
            'cod_fee_paise' => $codFee,
            'points_paise' => $pointsPaise,
            'net_items_paise' => $net,
            'total_paise' => $net + $delivery + $codFee - $pointsPaise,
            'points_earned' => $earned,
            'points_base' => $o['has_pandit'] ? intdiv($points, 1000000) : 0,
        ];
    }

    /** GST already sits inside the price, so it is taken out, not added on. */
    public static function taxInside(int $paise, int $gstBp): int
    {
        return (int) round($paise * $gstBp / (10000 + $gstBp));
    }
}
