<?php

namespace App\Domain\Payments;

use App\Domain\Pricing\PriceCalculator;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Refund;
use Illuminate\Support\Facades\DB;

class Invoicer
{
    public static function financialYear(): string
    {
        $now = now(config('vkk.timezone'));
        $y = $now->month >= 4 ? $now->year : $now->year - 1;

        return sprintf('%02d-%02d', $y % 100, ($y + 1) % 100);
    }

    /** Numbers never skip: the counter is locked and moves in the same transaction as the invoice. */
    private static function next(string $prefix): string
    {
        $name = $prefix.'/'.self::financialYear();
        DB::table('document_sequences')->insertOrIgnore(['name' => $name, 'last' => 0]);
        $last = DB::table('document_sequences')->where('name', $name)->lockForUpdate()->value('last') + 1;
        DB::table('document_sequences')->where('name', $name)->update(['last' => $last]);

        return $name.'/'.str_pad((string) $last, 6, '0', STR_PAD_LEFT);
    }

    public static function issue(Order $order): Invoice
    {
        return DB::transaction(function () use ($order) {
            if ($existing = $order->invoices()->where('type', 'invoice')->first()) {
                return $existing;
            }
            $rates = [];
            foreach ($order->items()->where('status', '!=', 'removed')->get() as $i) {
                $tax = PriceCalculator::taxInside($i->line_total_paise, $i->gst_rate_bp);
                $r = &$rates[$i->gst_rate_bp];
                $r = ['taxable_paise' => ($r['taxable_paise'] ?? 0) + $i->line_total_paise - $tax, 'tax_paise' => ($r['tax_paise'] ?? 0) + $tax];
                unset($r);
            }
            ksort($rates);

            return $order->invoices()->create(['number' => self::next('VK'), 'type' => 'invoice', 'totals' => $rates, 'amount_paise' => $order->total_paise]);
        });
    }

    public static function creditNote(Refund $refund): Invoice
    {
        return DB::transaction(fn () => Invoice::firstOrCreate(
            ['refund_id' => $refund->id, 'type' => 'credit_note'],
            ['order_id' => $refund->order_id, 'number' => self::next('CN'), 'totals' => [], 'amount_paise' => $refund->amount_paise],
        ));
    }
}
