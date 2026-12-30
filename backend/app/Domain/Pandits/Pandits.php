<?php

namespace App\Domain\Pandits;

use App\Domain\Notifications\Notifier;
use App\Domain\Orders\OrderStatus;
use App\Domain\Points\Points;
use App\Domain\Shared\Audit;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Admin;
use App\Models\Pandit;
use App\Models\PointAdjustment;
use App\Models\PointWallet;
use App\Models\User;
use Illuminate\Support\Str;

class Pandits
{
    public static function register(User $user, array $data): Pandit
    {
        $pandit = $user->pandit ?? Pandit::create([...$data, 'user_id' => $user->id, 'code' => self::newCode($data['display_name'])]);
        PointWallet::firstOrCreate(['pandit_id' => $pandit->id]);

        return $pandit;
    }

    private static function newCode(string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', Str::ascii(Str::before(trim($name), ' '))), 0, 6)) ?: 'PANDIT';
        do {
            $code = $base.random_int(100, 9999);
        } while (Pandit::where('code', $code)->exists());

        return $code;
    }

    public static function verify(Pandit $p, ?Admin $by): void
    {
        $was = $p->status;
        $p->update(['status' => 'verified', 'status_reason' => null, 'verified_at' => $p->verified_at ?? now()]);
        $p->kycDocuments()->where('status', 'submitted')->update(['status' => 'approved', 'reviewed_by' => $by?->id]);
        Points::unhold($p->refresh());
        Audit::log('pandit.verified', $p, ['status' => $was], ['status' => 'verified'], null, $by);
        Notifier::panditVerified($p);
    }

    public static function stop(Pandit $p, string $status, string $reason, ?Admin $by): void
    {
        $was = $p->status;
        $p->update(['status' => $status, 'status_reason' => $reason]);
        Points::hold($p);
        Audit::log("pandit.{$status}", $p, ['status' => $was], ['status' => $status], $reason, $by);
        Notifier::panditStopped($p);
    }

    /** Points can only be adjusted by hand with a reason and a second person. */
    public static function approveAdjustment(PointAdjustment $a, Admin $by): void
    {
        if ($a->refresh()->status !== 'requested') {
            return;
        }
        if ($a->requested_by === $by->id) {
            throw new Problem('SECOND_PERSON_NEEDED', 'A second person has to approve this adjustment.', '', 403);
        }
        Points::adjust($a->pandit, $a->points, $a->reason, "adjust:{$a->id}", $by->id);
        $a->update(['status' => 'approved', 'approved_by' => $by->id]);
        Audit::log('points.adjusted', $a->pandit, null, ['points' => $a->points], $a->reason, $by);
    }

    public static function referredIn90Days(Pandit $p): int
    {
        return $p->attributions()->whereHas('order', fn ($q) => $q->whereIn('status', [OrderStatus::Delivered, OrderStatus::Completed])->where('delivered_at', '>=', now()->subDays(90)))->count();
    }

    public static function reviewTiers(): int
    {
        $changed = 0;
        $r = Rules::all();
        foreach (Pandit::where('status', 'verified')->get() as $p) {
            $n = self::referredIn90Days($p);
            $tier = $n >= $r['tier_platinum_orders'] ? 'platinum' : ($n >= $r['tier_gold_orders'] ? 'gold' : 'silver');
            if ($tier !== $p->tier) {
                Audit::log('pandit.tier', $p, ['tier' => $p->tier], ['tier' => $tier], 'Monthly review');
                $p->update(['tier' => $tier]);
                $changed++;
            }
        }

        return $changed;
    }
}
