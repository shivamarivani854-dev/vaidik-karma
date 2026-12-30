<?php

namespace App\Domain\Orders;

use App\Domain\Delivery\Slots;
use App\Domain\Inventory\Stock;
use App\Domain\Notifications\Notifier;
use App\Domain\Payments\Invoicer;
use App\Domain\Payments\Refunds;
use App\Domain\Points\Points;
use App\Domain\Shared\Audit;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Admin;
use App\Models\Order;
use App\Models\OrderIssue;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;

/** The only place an order changes status. Side effects happen here, once, in the same transaction. */
class OrderFlow
{
    public static function move(Order $order, OrderStatus $to, string $actor = 'system', ?int $actorId = null, ?string $reason = null): Order
    {
        DB::transaction(function () use ($order, $to, $actor, $actorId, $reason) {
            $fresh = Order::whereKey($order->id)->lockForUpdate()->first();
            $from = $fresh->status;
            if ($from === $to) {
                return;
            }
            if (! $from->canBecome($to)) {
                throw new Problem('NOT_ALLOWED', "An order that is \"{$from->getLabel()}\" cannot become \"{$to->getLabel()}\".", 'यह बदलाव अब संभव नहीं है।', 409);
            }
            $fresh->status = $to;
            match ($to) {
                OrderStatus::Placed => $fresh->placed_at = now(),
                OrderStatus::Delivered => $fresh->delivered_at = now(),
                OrderStatus::Completed => $fresh->completed_at = now(),
                default => null,
            };
            $fresh->save();
            $fresh->history()->create(['from' => $from->value, 'to' => $to->value, 'actor_type' => $actor, 'actor_id' => $actorId, 'reason' => $reason, 'created_at' => now()]);
            self::effects($fresh, $from, $to);
        });
        $order->refresh();
        Notifier::orderMoved($order);

        return $order;
    }

    private static function effects(Order $o, OrderStatus $from, OrderStatus $to): void
    {
        switch ($to) {
            case OrderStatus::Placed:
                $o->delivery()->firstOrCreate([], ['status' => 'unassigned']);
                Points::earn($o);
                break;
            case OrderStatus::Packed:
                if ($from === OrderStatus::Packing) {
                    Stock::pack($o);
                    Invoicer::issue($o);
                } else {
                    $o->delivery->update(['status' => 'unassigned', 'rider_id' => null, 'failure_reason' => null]);
                }
                break;
            case OrderStatus::OutForDelivery:
                $o->delivery->update(['status' => 'picked_up', 'otp_encrypted' => (string) random_int(1000, 9999), 'otp_attempts' => 0, 'attempts' => $o->delivery->attempts + 1]);
                break;
            case OrderStatus::Delivered:
                $o->delivery->update(['status' => 'delivered', 'delivered_at' => now()]);
                break;
            case OrderStatus::DeliveryFailed:
                $o->delivery->update(['status' => 'failed']);
                break;
            case OrderStatus::Completed:
                Points::release($o);
                break;
            case OrderStatus::Cancelled:
                foreach ($o->items->where('status', '!=', 'removed') as $i) {
                    Stock::release($i);
                }
                Slots::free($o->zone_id, $o->slot_date, $o->slot_template_id);
                self::undo($o, 'cancel');
                if ($from === OrderStatus::PendingPayment) {
                    $o->payments()->where('status', 'created')->update(['status' => 'failed']);
                }
                break;
            case OrderStatus::Refunded:
                if ($from === OrderStatus::DeliveryFailed) {
                    Stock::restock($o);
                    $o->delivery->update(['status' => 'returned']);
                    if ($o->isCod()) {
                        $o->user->increment('cod_refusals');
                    }
                    self::undo($o, 'returned');
                    Refunds::remaining($o, 'Order returned');
                }
                break;
        }
    }

    private static function undo(Order $o, string $ref): void
    {
        Points::reverse($o, $o->subtotal_paise - $o->discount_paise, $ref);
        if ($o->points_paise > 0 && $o->user->pandit) {
            Points::giveBack($o, $o->user->pandit, intdiv($o->points_paise, 100), $ref);
        }
    }

    public static function cancel(Order $order, string $actor, ?int $actorId, string $reason, ?int $refundPaise = null): Order
    {
        if ($actor === 'customer' && ! $order->status->customerCanCancel()) {
            throw new Problem('CANNOT_CANCEL', 'Packing has started. Contact support to cancel.', 'पैकिंग शुरू हो चुकी है। रद्द करने के लिए सहायता से बात करें।', 409);
        }
        self::move($order, OrderStatus::Cancelled, $actor, $actorId, $reason);
        if ($order->capturedPayment()) {
            $refundPaise === null ? Refunds::remaining($order, $reason) : Refunds::request($order, $refundPaise, $reason, Admin::find($actorId));
            self::move($order, OrderStatus::Refunded, 'system', null, 'Refund started');
        }

        return $order;
    }

    /** Out of stock at packing: take the line off and give the money back. */
    public static function removeItem(OrderItem $item, string $reason, ?Admin $by): void
    {
        DB::transaction(function () use ($item, $reason, $by) {
            $order = Order::whereKey($item->order_id)->lockForUpdate()->first();
            self::assertEditable($order);
            Stock::release($item);
            $item->update(['status' => 'removed']);
            self::giveBackValue($order, $item->line_total_paise, "item:{$item->id}", $reason);
            Audit::log('order.item_removed', $order, null, ['item' => $item->name_en, 'value' => $item->line_total_paise], $reason, $by);
        });
        Notifier::itemRemoved($item);
    }

    /** Swap for something of equal or lower price. Any difference goes back to the customer. */
    public static function substituteItem(OrderItem $item, ProductVariant $v, ?Admin $by): void
    {
        DB::transaction(function () use ($item, $v, $by) {
            $order = Order::whereKey($item->order_id)->lockForUpdate()->first();
            self::assertEditable($order);
            if ($v->price_paise > $item->unit_price_paise) {
                throw new Problem('SUBSTITUTE_TOO_COSTLY', 'A substitute must cost the same or less.', '', 422);
            }
            Stock::reserve($v, $item->qty);
            Stock::release($item);
            $oldTotal = $item->line_total_paise;
            $gross = $v->price_paise * $item->qty;
            $discount = $item->unit_price_paise > 0 ? intdiv($item->discount_paise * $v->price_paise, $item->unit_price_paise) : 0;
            $was = $item->name_en;
            $item->update([
                'variant_id' => $v->id, 'name_en' => $v->product->name_en, 'name_hi' => $v->product->name_hi, 'label_en' => $v->label_en, 'label_hi' => $v->label_hi,
                'art' => $v->product->art, 'hsn_code' => $v->product->hsn_code, 'gst_rate_bp' => $v->product->gst_rate_bp, 'mrp_paise' => $v->mrp_paise,
                'unit_price_paise' => $v->price_paise, 'discount_paise' => $discount, 'line_total_paise' => $gross - $discount, 'status' => 'substituted', 'packed' => false,
            ]);
            if ($oldTotal > $gross - $discount) {
                self::giveBackValue($order, $oldTotal - ($gross - $discount), "sub:{$item->id}:{$v->id}", "Substitute for {$was}");
            }
            Audit::log('order.item_substituted', $order, ['item' => $was], ['item' => $v->product->name_en], null, $by);
        });
        Notifier::itemSubstituted($item);
    }

    private static function assertEditable(Order $order): void
    {
        if (! in_array($order->status, [OrderStatus::Placed, OrderStatus::Confirmed, OrderStatus::Packing], true)) {
            throw new Problem('NOT_ALLOWED', 'Items can only be changed before the order is packed.', '', 409);
        }
    }

    /** Give back part of an order's item value: points first in proportion, the rest in money. */
    public static function giveBackValue(Order $order, int $valuePaise, string $ref, string $reason, ?Admin $by = null): void
    {
        $net = $order->subtotal_paise - $order->discount_paise;
        // Everything lost so far: removed and cheaper substituted lines, plus amounts given back for issues.
        $kept = (int) $order->items()->where('status', '!=', 'removed')->sum('line_total_paise');
        $lost = $net - $kept + (int) $order->issues()->where('status', 'resolved')->sum('amount_paise');
        Points::reverse($order, min($net, $lost), $ref);

        $asPoints = $net > 0 ? intdiv(intdiv($valuePaise * $order->points_paise, $net), 100) : 0;
        if ($asPoints > 0 && $order->user->pandit) {
            Points::giveBack($order, $order->user->pandit, $asPoints, $ref);
        }
        $money = $valuePaise - $asPoints * 100;
        if ($order->capturedPayment()) {
            Refunds::request($order, $money, $reason, $by);
        } elseif ($order->isCod() && ! $order->delivered_at) {
            $order->update(['total_paise' => max(0, $order->total_paise - $money)]);
        } elseif ($order->isCod()) {
            Refunds::request($order, $money, $reason, $by); // paid out to a UPI id
        }
    }

    public static function reportIssue(Order $order, array $data): OrderIssue
    {
        $late = $order->delivered_at?->copy()->addHours(Rules::get('issue_window_hours'))->isPast();
        if (! in_array($order->status, [OrderStatus::Delivered, OrderStatus::IssueReported], true) || $late) {
            throw new Problem('ISSUE_WINDOW_CLOSED', 'Problems can be reported within 24 hours of delivery. Contact support for help.', 'समस्या डिलीवरी के 24 घंटे के भीतर बताई जा सकती है। मदद के लिए सहायता से बात करें।', 409);
        }
        $issue = $order->issues()->create($data);
        if ($order->status === OrderStatus::Delivered) {
            self::move($order, OrderStatus::IssueReported, 'customer', $order->user_id, $data['type']);
        }

        return $issue;
    }

    public static function resolveIssue(OrderIssue $issue, string $resolution, int $amountPaise, ?Admin $by): void
    {
        DB::transaction(function () use ($issue, $resolution, $amountPaise, $by) {
            $issue->update(['status' => 'resolved', 'resolution' => $resolution, 'amount_paise' => $amountPaise, 'resolved_at' => now()]);
            if ($amountPaise > 0) {
                self::giveBackValue($issue->order, $amountPaise, "issue:{$issue->id}", "Issue: {$issue->type}", $by);
            }
            Audit::log('issue.resolved', $issue, null, ['resolution' => $resolution, 'amount_paise' => $amountPaise], null, $by);
        });
        $order = $issue->order->refresh();
        if ($order->status === OrderStatus::IssueReported && ! $order->issues()->where('status', 'open')->exists()) {
            self::move($order, OrderStatus::Completed, 'admin', $by?->id, 'Issue resolved');
        }
    }

    /** 48 hours after delivery with no open issue, the order is done and the Pandit's points are released. */
    public static function completeDue(): int
    {
        $due = Order::where('status', OrderStatus::Delivered)->where('delivered_at', '<=', now()->subHours(Rules::get('points_release_hours')))->get();
        $due->each(fn (Order $o) => self::move($o, OrderStatus::Completed, 'system', null, 'Issue window closed'));

        return $due->count();
    }

    public static function cancelUnpaid(): int
    {
        $due = Order::where('status', OrderStatus::PendingPayment)->where('created_at', '<=', now()->subMinutes(Rules::get('payment_timeout_minutes')))->get();
        $due->each(fn (Order $o) => self::move($o, OrderStatus::Cancelled, 'system', null, 'Payment not received in time'));

        return $due->count();
    }
}
