<?php

namespace App\Domain\Payments;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus;
use App\Domain\Shared\Problem;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class Payments
{
    public static function gateway(): PaymentGateway
    {
        return app(PaymentGateway::class);
    }

    public static function start(Order $order): Payment
    {
        return $order->payments()->create([
            'provider' => self::gateway()->name(),
            'provider_order_id' => self::gateway()->createOrder($order->total_paise, $order->public_no),
            'amount_paise' => $order->total_paise,
        ]);
    }

    /** The app, the webhook and the reconciliation job all end up here. Only the first one has an effect. */
    public static function captured(string $providerOrderId, string $paymentId, int $amountPaise, ?string $method, array $raw = []): Order
    {
        $order = DB::transaction(function () use ($providerOrderId, $paymentId, $amountPaise, $method, $raw) {
            $p = Payment::where('provider_order_id', $providerOrderId)->orderBy('id')->lockForUpdate()->first();
            if (! $p) {
                throw new Problem('PAYMENT_UNKNOWN', 'We could not match this payment.', 'यह भुगतान नहीं मिला।', 404);
            }
            if ($p->provider_payment_id === $paymentId) {
                return $p->order;
            }
            if ($p->status === 'captured') {
                // Paid twice for one order: send the second payment straight back.
                if (! Payment::where('provider_payment_id', $paymentId)->exists()) {
                    $second = $p->order->payments()->create(['provider' => $p->provider, 'provider_order_id' => $providerOrderId, 'provider_payment_id' => $paymentId, 'amount_paise' => $amountPaise, 'method' => $method, 'status' => 'refunded', 'raw' => $raw]);
                    $p->order->refunds()->create(['payment_id' => $second->id, 'amount_paise' => $amountPaise, 'reason' => 'Paid twice', 'provider_refund_id' => self::gateway()->refund($paymentId, $amountPaise), 'status' => 'processed']);
                }

                return $p->order;
            }
            if ($amountPaise !== (int) $p->amount_paise) {
                throw new Problem('PAYMENT_MISMATCH', 'The amount paid does not match the order.', 'भुगतान राशि ऑर्डर से मेल नहीं खाती।', 409);
            }
            $p->update(['provider_payment_id' => $paymentId, 'method' => $method, 'status' => 'captured', 'raw' => $raw]);

            return $p->order;
        });

        $order->refresh();
        if ($order->status === OrderStatus::PendingPayment) {
            OrderFlow::move($order, OrderStatus::Placed, 'system', null, 'Payment received');
        } elseif ($order->status === OrderStatus::Cancelled) {
            // The money arrived after the order timed out.
            Refunds::remaining($order, 'Payment arrived after the order was cancelled');
            OrderFlow::move($order, OrderStatus::Refunded, 'system', null, 'Late payment returned');
        }

        return $order;
    }

    /** Asks the provider about orders that have waited too long for a webhook. */
    public static function reconcile(): int
    {
        $fixed = 0;
        $waiting = Payment::where('status', 'created')->where('created_at', '<=', now()->subMinutes(15))
            ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::PendingPayment))->get();
        foreach ($waiting as $p) {
            if ($hit = self::gateway()->capturedPayment($p->provider_order_id)) {
                self::captured($p->provider_order_id, $hit['id'], $hit['amount'], $hit['method'], ['via' => 'reconciliation']);
                $fixed++;
            }
        }

        return $fixed;
    }
}
