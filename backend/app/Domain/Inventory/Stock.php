<?php

namespace App\Domain\Inventory;

use App\Domain\Shared\Problem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\StockLevel;
use App\Models\StockMovement;

/** Stock is reserved when an order is placed and leaves the shelf when it is packed. */
class Stock
{
    private static function row(int $variantId): ?StockLevel
    {
        return StockLevel::where('variant_id', $variantId)->lockForUpdate()->first();
    }

    public static function reserve(ProductVariant $v, int $qty): void
    {
        $s = self::row($v->id);
        $ok = $s && ($s->availability_mode === 'daily' ? $s->available_today : $s->on_hand - $s->reserved >= $qty);
        if (! $ok) {
            throw new Problem('OUT_OF_STOCK', "{$v->fullName()} is out of stock.", "{$v->product->name_hi} अभी उपलब्ध नहीं है।", 409, ['variant_id' => $v->public_id]);
        }
        $s->increment('reserved', $qty);
    }

    public static function release(OrderItem $i): void
    {
        if ($i->variant_id && ($s = self::row($i->variant_id))) {
            $s->update(['reserved' => max(0, $s->reserved - $i->qty)]);
        }
    }

    public static function pack(Order $order): void
    {
        foreach ($order->items->where('status', '!=', 'removed') as $i) {
            if (! $i->variant_id || ! ($s = self::row($i->variant_id))) {
                continue;
            }
            $s->reserved = max(0, $s->reserved - $i->qty);
            if ($s->availability_mode === 'stocked') {
                $s->on_hand -= $i->qty;
                self::move($s, -$i->qty, 'sale', 'order', $order->id);
            }
            $s->save();
        }
    }

    public static function restock(Order $order): void
    {
        foreach ($order->items->where('status', '!=', 'removed')->where('is_perishable', false) as $i) {
            if ($i->variant_id && ($s = self::row($i->variant_id)) && $s->availability_mode === 'stocked') {
                $s->increment('on_hand', $i->qty);
                self::move($s, $i->qty, 'return', 'order', $order->id);
            }
        }
    }

    public static function adjust(StockLevel $s, int $qty, string $type, ?string $note, ?int $adminId): void
    {
        $s->increment('on_hand', $qty);
        self::move($s, $qty, $type, null, null, $note, $adminId);
    }

    private static function move(StockLevel $s, int $qty, string $type, ?string $refType, ?int $refId, ?string $note = null, ?int $adminId = null): void
    {
        StockMovement::create(['warehouse_id' => $s->warehouse_id, 'variant_id' => $s->variant_id, 'qty' => $qty, 'type' => $type, 'ref_type' => $refType, 'ref_id' => $refId, 'note' => $note, 'admin_id' => $adminId]);
    }
}
