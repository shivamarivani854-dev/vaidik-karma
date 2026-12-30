<?php

namespace App\Domain\Points;

use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointCredit;
use App\Models\PointLedger;
use App\Models\PointWallet;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * The Pandit's points account. Every movement is a ledger row, written with the wallet total
 * in one transaction under a row lock. Repeating a call with the same key does nothing.
 */
class Points
{
    private static function locked(Pandit $pandit, Closure $work): mixed
    {
        return DB::transaction(function () use ($pandit, $work) {
            PointWallet::firstOrCreate(['pandit_id' => $pandit->id]);
            $wallet = PointWallet::where('pandit_id', $pandit->id)->lockForUpdate()->first();
            $result = $work($wallet);
            $wallet->save();

            return $result;
        });
    }

    private static function write(PointWallet $w, string $type, int $points, string $bucket, string $key, ?int $orderId = null, ?string $reason = null, ?int $by = null): bool
    {
        if ($points === 0 || PointLedger::where('idempotency_key', $key)->exists()) {
            return false;
        }
        PointLedger::create([
            'pandit_id' => $w->pandit_id, 'entry_type' => $type, 'points' => $points, 'bucket' => $bucket, 'order_id' => $orderId,
            'idempotency_key' => $key, 'reason' => $reason, 'created_by' => $by, 'created_at' => now(),
        ]);
        $w->{$bucket} += $points;

        return true;
    }

    /** New points become a spendable lot. If the wallet was negative, they clear that first. */
    private static function addLot(PointWallet $w, int $points, ?int $orderId): void
    {
        $before = $w->available - $points;
        $usable = $points + min(0, $before);
        if ($usable > 0) {
            PointCredit::create(['pandit_id' => $w->pandit_id, 'order_id' => $orderId, 'remaining' => $usable, 'expires_at' => now()->addMonths(Rules::get('points_expiry_months'))]);
        }
    }

    private static function consumeLots(PointWallet $w, int $points): void
    {
        foreach (PointCredit::where('pandit_id', $w->pandit_id)->where('remaining', '>', 0)->orderBy('expires_at')->orderBy('id')->get() as $lot) {
            if ($points <= 0) {
                break;
            }
            $take = min($points, $lot->remaining);
            $lot->decrement('remaining', $take);
            $points -= $take;
        }
    }

    /** Points still standing from one referred order, per bucket. */
    private static function standing(int $orderId): array
    {
        return PointLedger::where('order_id', $orderId)
            ->whereIn('entry_type', ['earn', 'release', 'reverse', 'hold', 'unhold'])
            ->selectRaw('bucket, sum(points) as total')->groupBy('bucket')->pluck('total', 'bucket')->map(fn ($v) => (int) $v)->all();
    }

    public static function earn(Order $order): void
    {
        $a = $order->attribution;
        if (! $a || $a->points <= 0) {
            return;
        }
        self::locked($a->pandit, function (PointWallet $w) use ($order, $a) {
            $hold = ! $a->pandit->isVerified() || ! empty($a->flags);
            self::write($w, 'earn', $a->points, $hold ? 'held' : 'pending', "earn:{$order->id}", $order->id);
        });
    }

    /** Called when an order completes, and again for old orders when a Pandit is verified. */
    public static function release(Order $order): void
    {
        $a = $order->attribution()->with('pandit')->first();
        if (! $a || ! $order->completed_at || ! $a->pandit->isVerified() || ! empty($a->flags)) {
            return;
        }
        self::locked($a->pandit, function (PointWallet $w) use ($order) {
            foreach (['pending', 'held'] as $bucket) {
                $n = self::standing($order->id)[$bucket] ?? 0;
                if ($n > 0 && self::write($w, 'release', -$n, $bucket, "release:{$order->id}:{$bucket}:out", $order->id)) {
                    self::write($w, 'release', $n, 'available', "release:{$order->id}:{$bucket}:in", $order->id);
                    $w->lifetime_earned += $n;
                    self::addLot($w, $n, $order->id);
                }
            }
        });
    }

    /** On verification: completed orders pay out, open ones go back to waiting for delivery. */
    public static function unhold(Pandit $pandit): void
    {
        $ids = PointLedger::where('pandit_id', $pandit->id)->where('bucket', 'held')->whereNotNull('order_id')->distinct()->pluck('order_id');
        foreach (Order::whereIn('id', $ids)->with('attribution.pandit')->get() as $order) {
            if (! empty($order->attribution?->flags)) {
                continue; // still under review
            }
            if ($order->completed_at) {
                self::release($order);

                continue;
            }
            self::locked($pandit, function (PointWallet $w) use ($order) {
                $n = self::standing($order->id)['held'] ?? 0;
                $try = PointLedger::where('order_id', $order->id)->where('entry_type', 'unhold')->count();
                if ($n > 0 && self::write($w, 'unhold', -$n, 'held', "unhold:{$order->id}:{$try}:out", $order->id)) {
                    self::write($w, 'unhold', $n, 'pending', "unhold:{$order->id}:{$try}:in", $order->id);
                }
            });
        }
    }

    /** On suspension: points not yet paid out are held. */
    public static function hold(Pandit $pandit): void
    {
        $ids = PointLedger::where('pandit_id', $pandit->id)->where('bucket', 'pending')->whereNotNull('order_id')->distinct()->pluck('order_id');
        foreach ($ids as $id) {
            self::locked($pandit, function (PointWallet $w) use ($id) {
                $n = self::standing($id)['pending'] ?? 0;
                $try = PointLedger::where('order_id', $id)->where('entry_type', 'hold')->count();
                if ($n > 0 && self::write($w, 'hold', -$n, 'pending', "hold:{$id}:{$try}:out", $id)) {
                    self::write($w, 'hold', $n, 'held', "hold:{$id}:{$try}:in", $id);
                }
            });
        }
    }

    /**
     * Take points back after a cancellation or refund.
     *
     * @param  int  $lostPaise  total item value lost on this order so far, not just this time
     */
    public static function reverse(Order $order, int $lostPaise, string $ref): void
    {
        $a = $order->attribution;
        $net = $order->subtotal_paise - $order->discount_paise;
        if (! $a || $a->points <= 0 || $net <= 0) {
            return;
        }
        self::locked($a->pandit, function (PointWallet $w) use ($order, $a, $lostPaise, $net, $ref) {
            $target = $lostPaise >= $net ? $a->points : intdiv($a->points * $lostPaise, $net);
            $done = -(int) PointLedger::where('order_id', $order->id)->where('entry_type', 'reverse')->sum('points');
            $need = $target - $done;
            foreach (['held', 'pending', 'available'] as $bucket) {
                $have = self::standing($order->id)[$bucket] ?? 0;
                $take = min($need, max(0, $have));
                if ($take > 0 && self::write($w, 'reverse', -$take, $bucket, "reverse:{$order->id}:{$ref}:{$bucket}", $order->id)) {
                    if ($bucket === 'available') {
                        self::consumeLots($w, $take); // may leave the wallet negative if already spent
                        $w->lifetime_earned -= $take;
                    }
                    $need -= $take;
                }
            }
        });
    }

    public static function redeem(Order $order, Pandit $pandit): void
    {
        $n = intdiv($order->points_paise, 100);
        if ($n <= 0) {
            return;
        }
        self::locked($pandit, function (PointWallet $w) use ($order, $n) {
            if ($w->available < $n) {
                throw new Problem('INSUFFICIENT_POINTS', 'You do not have enough points for this order.', 'इस ऑर्डर के लिए पर्याप्त अंक नहीं हैं।', 409);
            }
            if (self::write($w, 'redeem', -$n, 'available', "redeem:{$order->id}", $order->id)) {
                self::consumeLots($w, $n);
                $w->lifetime_spent += $n;
            }
        });
    }

    public static function giveBack(Order $order, Pandit $pandit, int $points, string $ref): void
    {
        self::locked($pandit, function (PointWallet $w) use ($order, $points, $ref) {
            $used = -(int) PointLedger::where('order_id', $order->id)->whereIn('entry_type', ['redeem', 'redeem_reversal'])->sum('points');
            $n = min($points, $used);
            if ($n > 0 && self::write($w, 'redeem_reversal', $n, 'available', "redeem_reversal:{$order->id}:{$ref}", $order->id)) {
                $w->lifetime_spent -= $n;
                self::addLot($w, $n, $order->id);
            }
        });
    }

    public static function adjust(Pandit $pandit, int $points, string $reason, string $key, ?int $by): void
    {
        self::locked($pandit, function (PointWallet $w) use ($points, $reason, $key, $by) {
            if (self::write($w, 'adjustment', $points, 'available', $key, null, $reason, $by)) {
                $points > 0 ? self::addLot($w, $points, null) : self::consumeLots($w, -$points);
            }
        });
    }

    public static function expire(): int
    {
        $count = 0;
        foreach (PointCredit::with('pandit')->where('remaining', '>', 0)->where('expires_at', '<=', now())->get() as $lot) {
            self::locked($lot->pandit, function (PointWallet $w) use ($lot, &$count) {
                $lot->refresh();
                if ($lot->remaining > 0 && self::write($w, 'expire', -$lot->remaining, 'available', "expire:{$lot->id}")) {
                    $count += $lot->remaining;
                    $lot->update(['remaining' => 0]);
                }
            });
        }

        return $count;
    }

    /** Recompute from the ledger. Anything returned here is a P0 bug. */
    public static function mismatches(): array
    {
        $bad = [];
        foreach (PointWallet::all() as $w) {
            $sum = PointLedger::where('pandit_id', $w->pandit_id)->selectRaw('bucket, sum(points) as total')->groupBy('bucket')->pluck('total', 'bucket');
            $lots = (int) PointCredit::where('pandit_id', $w->pandit_id)->sum('remaining');
            foreach (['pending', 'held', 'available'] as $b) {
                if ((int) ($sum[$b] ?? 0) !== (int) $w->{$b}) {
                    $bad[] = "pandit {$w->pandit_id}: {$b}";
                }
            }
            if ($lots !== max(0, (int) $w->available)) {
                $bad[] = "pandit {$w->pandit_id}: lots";
            }
        }

        return $bad;
    }

    /** Value of points spent this tax year (April to March), for the TDS threshold. */
    public static function benefitThisYear(Pandit $pandit): int
    {
        $now = now(config('vkk.timezone'));
        $start = $now->copy()->setDate($now->month >= 4 ? $now->year : $now->year - 1, 4, 1)->startOfDay()->utc();

        return -100 * (int) PointLedger::where('pandit_id', $pandit->id)->whereIn('entry_type', ['redeem', 'redeem_reversal'])->where('created_at', '>=', $start)->sum('points');
    }
}
