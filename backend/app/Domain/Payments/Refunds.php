<?php

namespace App\Domain\Payments;

use App\Domain\Shared\Audit;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Refund;
use Throwable;

class Refunds
{
    /** Refund whatever has not been refunded yet. */
    public static function remaining(Order $order, string $reason): ?Refund
    {
        $p = $order->capturedPayment();
        $left = $p ? $p->amount_paise - self::spoken($order) : 0;

        return $left > 0 ? self::request($order, $left, $reason, null) : null;
    }

    private static function spoken(Order $order): int
    {
        return (int) $order->refunds()->where('status', '!=', 'failed')->where('reason', '!=', 'Paid twice')->sum('amount_paise');
    }

    /** Large refunds started by staff wait for Finance. Automatic ones do not. */
    public static function request(Order $order, int $paise, string $reason, ?Admin $by, ?string $upi = null): ?Refund
    {
        if ($paise <= 0) {
            return null;
        }
        $p = $order->capturedPayment();
        $limit = $p ? $p->amount_paise : ($order->isCod() ? $order->total_paise : 0);
        if ($paise > $limit - self::spoken($order)) {
            throw new Problem('REFUND_TOO_LARGE', 'This is more than the customer has left to be refunded.', '', 422);
        }
        $needsApproval = $by && $paise > Rules::get('refund_approval_above_paise') && ! $by->hasAnyRole(['finance', 'super_admin']);
        $refund = $order->refunds()->create([
            'payment_id' => $p?->id, 'amount_paise' => $paise, 'reason' => $reason, 'upi_id' => $upi,
            'status' => $needsApproval ? 'needs_approval' : 'pending', 'initiated_by' => $by?->id,
        ]);
        if ($by) {
            Audit::log('refund.requested', $order, null, ['amount_paise' => $paise], $reason, $by);
        }
        if (! $needsApproval) {
            self::process($refund);
        }

        return $refund;
    }

    public static function approve(Refund $refund, Admin $by): void
    {
        if ($refund->refresh()->status !== 'needs_approval') {
            return;
        }
        if ($refund->initiated_by === $by->id) {
            throw new Problem('SECOND_PERSON_NEEDED', 'A second person has to approve this refund.', '', 403);
        }
        $refund->update(['status' => 'pending', 'approved_by' => $by->id]);
        Audit::log('refund.approved', $refund, null, ['amount_paise' => $refund->amount_paise], null, $by);
        self::process($refund);
    }

    public static function process(Refund $refund): void
    {
        if (! $refund->payment) {
            return; // cash order: Finance sends it to a UPI id, then marks it paid
        }
        try {
            $id = Payments::gateway()->refund($refund->payment->provider_payment_id, $refund->amount_paise);
        } catch (Throwable $e) {
            report($e);
            $refund->update(['status' => 'failed']);

            return;
        }
        self::done($refund, $id);
    }

    public static function done(Refund $refund, ?string $providerId = null): void
    {
        $refund->update(['status' => 'processed', 'provider_refund_id' => $providerId]);
        $order = $refund->order;
        $order->increment('refunded_paise', $refund->amount_paise);
        if ($p = $refund->payment) {
            $p->update(['status' => $order->refunded_paise >= $p->amount_paise ? 'refunded' : 'partly_refunded']);
        }
        if ($order->invoices()->where('type', 'invoice')->exists()) {
            Invoicer::creditNote($refund);
        }
    }
}
