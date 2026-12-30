<?php

namespace App\Domain\Referral;

use App\Domain\Shared\Phone;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Address;
use App\Models\Cart;
use App\Models\CustomerPanditLink;
use App\Models\Pandit;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Support\Facades\RateLimiter;

/** Decides which Pandit gets credit: typed code, then list link, then the one used in the last 90 days. */
class Attribution
{
    public static function findByCode(string $input): ?Pandit
    {
        $phone = Phone::normalise($input);

        return $phone
            ? Pandit::whereHas('user', fn ($q) => $q->where('phone', $phone))->first()
            : Pandit::where('code', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input)))->first();
    }

    /** Five wrong tries in ten minutes, then a pause. The answer never says whose number it is. */
    public static function check(string $input, User $user, string $device): Pandit
    {
        $key = 'pandit-code:'.$device;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw new Problem('PANDIT_CODE_BLOCKED', 'Too many tries. Try again in 10 minutes.', 'बहुत बार कोशिश हुई। 10 मिनट बाद फिर कोशिश करें।', 429);
        }
        $pandit = self::findByCode($input);
        if (! $pandit || ! $pandit->canRefer()) {
            RateLimiter::hit($key, 600);
            throw new Problem('PANDIT_CODE_INVALID', 'No Pandit found with this code or number.', 'इस कोड या नंबर से कोई पंडित नहीं मिले।');
        }
        if ($pandit->user_id === $user->id) {
            throw new Problem('SELF_REFERRAL', 'You cannot use your own code. Shop in Pandit mode to spend your points.', 'अपना कोड खुद इस्तेमाल नहीं कर सकते। अंक खर्च करने के लिए पंडित मोड में खरीदें।');
        }
        RateLimiter::clear($key);

        return $pandit;
    }

    /** @return array{0: ?Pandit, 1: ?string} the Pandit and how they were found */
    public static function forCart(Cart $cart): array
    {
        if ($cart->mode === 'pandit' || $cart->pandit_removed) {
            return [null, null];
        }
        if ($cart->pandit_id) {
            $p = $cart->pandit;

            return $p?->canRefer() && $p->user_id !== $cart->user_id ? [$p, $cart->pandit_source] : [null, null];
        }
        $link = CustomerPanditLink::where('user_id', $cart->user_id)
            ->where('last_used_at', '>=', now()->subDays(Rules::get('remember_pandit_days')))->first();
        $p = $link?->pandit;

        return $p?->canRefer() && $p->user_id !== $cart->user_id ? [$p, 'remembered'] : [null, null];
    }

    /** Same phone blocks the referral. Same device or home address only flags it, and holds the points. */
    public static function selfReferral(Pandit $pandit, User $user, ?Address $address): array
    {
        if ($pandit->user_id === $user->id || ($address && Phone::normalise($address->contact_phone) === $pandit->user->phone)) {
            return ['blocked' => true, 'flags' => ['same_person']];
        }
        $flags = [];
        $devices = UserDevice::where('user_id', $user->id)->pluck('device_id');
        if ($devices->isNotEmpty() && UserDevice::where('user_id', $pandit->user_id)->whereIn('device_id', $devices)->exists()) {
            $flags[] = 'same_device';
        }
        if ($address) {
            $norm = fn ($a) => preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower($a->house.$a->street_area)).$a->pincode;
            if (Address::where('user_id', $pandit->user_id)->get()->contains(fn ($a) => $norm($a) === $norm($address))) {
                $flags[] = 'same_address';
            }
        }

        return ['blocked' => false, 'flags' => $flags];
    }

    public static function remember(User $user, Pandit $pandit): void
    {
        CustomerPanditLink::updateOrCreate(['user_id' => $user->id], ['pandit_id' => $pandit->id, 'last_used_at' => now()]);
    }

    public static function pointsRate(Pandit $pandit, array $rules): int
    {
        return (int) ($rules["points_{$pandit->tier}_bp"] ?? $rules['points_silver_bp']);
    }
}
