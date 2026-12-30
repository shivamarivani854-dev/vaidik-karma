<?php

namespace App\Domain\Orders;

use App\Domain\Delivery\Slots;
use App\Domain\Inventory\Stock;
use App\Domain\Payments\Payments;
use App\Domain\Points\Points;
use App\Domain\Referral\Attribution;
use App\Domain\Shared\Problem;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PlaceOrder
{
    public static function run(User $user, Cart $cart, array $in, string $key): Order
    {
        if ($existing = Order::where('user_id', $user->id)->where('idempotency_key', $key)->first()) {
            return $existing; // a double tap or a retry on a weak network
        }

        $order = DB::transaction(function () use ($user, $cart, $in, $key) {
            // One checkout at a time per account, so a double tap cannot slip through.
            User::whereKey($user->id)->lockForUpdate()->first();
            if ($existing = Order::where('user_id', $user->id)->where('idempotency_key', $key)->first()) {
                return $existing;
            }
            if (! empty($in['quote_id'])) {
                Quote::where('public_id', $in['quote_id'])->lockForUpdate()->first();
            }

            $c = new Checkout($user, $cart, $in);
            $c->throwIfBlocked();
            if ((int) $in['expected_total_paise'] !== $c->price['total_paise']) {
                throw new Problem('PRICE_CHANGED', 'The total has changed. Check it and confirm again.', 'कुल राशि बदल गई है। देखकर दोबारा पुष्टि करें।', 409, ['old_total_paise' => (int) $in['expected_total_paise'], 'new_total_paise' => $c->price['total_paise']]);
            }

            Slots::book($c->zone, $c->slotDate, $c->slot);
            foreach ($c->lines as $l) {
                if ($l['variant']) {
                    Stock::reserve($l['variant'], $l['qty']);
                }
            }
            [$start, $end] = Slots::times($c->slotDate, $c->slot);

            $order = Order::create([
                'public_no' => self::number(),
                'user_id' => $user->id,
                'mode' => $cart->mode,
                'address_id' => $c->address->id,
                'address_snapshot' => $c->address->only(['label', 'contact_name', 'contact_phone', 'house', 'street_area', 'landmark', 'city', 'pincode', 'lat', 'lng']),
                'zone_id' => $c->zone->id,
                'puja_id' => $c->pujaId,
                'puja_at' => $c->pujaAt,
                'slot_date' => $c->slotDate,
                'slot_template_id' => $c->slot->id,
                'slot_starts_at' => $start->utc(),
                'slot_ends_at' => $end->utc(),
                'status' => OrderStatus::PendingPayment,
                ...collect($c->price)->only(['mrp_total_paise', 'subtotal_paise', 'discount_paise', 'delivery_fee_paise', 'cod_fee_paise', 'points_paise', 'total_paise'])->all(),
                'payment_method' => $c->payment,
                'source' => $c->quote ? 'quote' : ($c->listId ? 'list' : ($c->pujaId ? 'kit' : 'shop')),
                'quote_id' => $c->quote?->id,
                'rule_version_id' => $c->ruleVersionId,
                'idempotency_key' => $key,
            ]);

            foreach ($c->lines as $k => $l) {
                $v = $l['variant'];
                $order->items()->create([
                    'variant_id' => $v?->id,
                    'name_en' => $l['name_en'], 'name_hi' => $l['name_hi'],
                    'label_en' => $v?->label_en, 'label_hi' => $v?->label_hi,
                    'art' => $v?->product->art,
                    'hsn_code' => $v?->product->hsn_code, 'gst_rate_bp' => $v?->product->gst_rate_bp ?? 0,
                    'qty' => $l['qty'], 'mrp_paise' => $l['mrp_paise'], 'unit_price_paise' => $l['price_paise'],
                    ...$c->price['lines'][$k],
                    'points_rate_bp' => $l['points_bp'],
                    'is_perishable' => $v?->product->is_perishable ?? false, 'is_food' => $v?->product->is_food ?? false,
                ]);
            }

            if ($c->pandit) {
                $order->attribution()->create([
                    'pandit_id' => $c->pandit->id, 'source' => $c->panditSource, 'pandit_list_id' => $c->listId,
                    'discount_paise' => $c->price['discount_paise'], 'points' => $c->price['points_earned'], 'flags' => $c->flags ?: null,
                ]);
                Attribution::remember($user, $c->pandit);
                $bonus = $c->price['points_earned'] - $c->price['points_base'];
                if ($c->campaign && $bonus > 0) {
                    $c->campaign->increment('used_points', $bonus);
                }
            }
            if ($c->spender && $order->points_paise > 0) {
                Points::redeem($order, $c->spender);
            }
            $order->history()->create(['to' => OrderStatus::PendingPayment->value, 'actor_type' => 'customer', 'actor_id' => $user->id, 'created_at' => now()]);

            if ($c->quote) {
                $c->quote->update(['status' => 'accepted']);
                $c->quote->upload->update(['status' => 'accepted']);
            } else {
                $cart->items()->delete();
            }
            $cart->update(['pandit_id' => null, 'pandit_source' => null, 'pandit_removed' => false, 'source_list_id' => null, 'puja_id' => null]);

            return $order;
        }, 3);

        if ($order->status === OrderStatus::PendingPayment) {
            // Nothing left to pay (all points) or cash at the door: no gateway needed.
            if ($order->isCod() || $order->total_paise === 0) {
                OrderFlow::move($order, OrderStatus::Placed, 'system', null, $order->isCod() ? 'Cash on delivery' : 'Paid with points');
            } elseif (! $order->payments()->exists()) {
                Payments::start($order);
            }
        }

        return $order->refresh();
    }

    private static function number(): string
    {
        do {
            $no = 'VK-'.substr(str_shuffle(str_repeat('ABCDEFGHJKMNPQRSTUVWXYZ23456789', 2)), 0, 6);
        } while (Order::where('public_no', $no)->exists());

        return $no;
    }
}
