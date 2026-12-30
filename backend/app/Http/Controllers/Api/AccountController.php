<?php

namespace App\Http\Controllers\Api;

use App\Domain\Delivery\ZoneLocator;
use App\Domain\Identity\Otp;
use App\Domain\Orders\OrderStatus;
use App\Domain\Shared\Phone;
use App\Domain\Shared\Problem;
use App\Http\Present;
use App\Models\Address;
use App\Models\AppNotification;
use App\Models\Consent;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends ApiController
{
    private const PURPOSES = ['terms', 'privacy', 'order_updates', 'marketing'];

    public function requestOtp(Request $r): JsonResponse
    {
        $phone = Phone::normalise($r->input('phone')) ?? throw new Problem('PHONE_INVALID', 'Enter a 10-digit mobile number.', '10 अंकों का मोबाइल नंबर डालें।');
        Otp::send($phone, $r->ip(), $this->device($r), $r->input('channel') === 'sms' ? 'sms' : 'whatsapp');

        return response()->json(['sent' => true, 'resend_after' => 30, 'test_code' => Otp::testCode()]);
    }

    public function verifyOtp(Request $r): JsonResponse
    {
        $phone = Phone::normalise($r->input('phone')) ?? throw new Problem('PHONE_INVALID', 'Enter a 10-digit mobile number.', '10 अंकों का मोबाइल नंबर डालें।');
        Otp::check($phone, (string) $r->input('code'));
        $user = User::firstOrCreate(['phone' => $phone], ['preferred_language' => $r->input('language') === 'en' ? 'en' : 'hi']);
        if ($user->status === 'blocked') {
            throw new Problem('ACCOUNT_BLOCKED', 'This account is blocked. Contact support.', 'यह खाता बंद है। सहायता से बात करें।', 403);
        }
        UserDevice::updateOrCreate(['user_id' => $user->id, 'device_id' => $this->device($r)], ['platform' => $r->header('X-Platform'), 'app_version' => $r->header('X-App-Version'), 'last_seen_at' => now()]);
        foreach (['terms', 'privacy', 'order_updates'] as $p) {
            Consent::firstOrCreate(['user_id' => $user->id, 'purpose' => $p], ['granted_at' => now()]);
        }

        return response()->json(['token' => $user->createToken($this->device($r), ['app'], now()->addDays(90))->plainTextToken, 'user' => Present::user($user->refresh()), 'is_new' => ! $user->name]);
    }

    public function logout(Request $r): JsonResponse
    {
        $r->boolean('all') ? $this->user($r)->tokens()->delete() : $this->user($r)->currentAccessToken()->delete();

        return response()->json(['ok' => true]);
    }

    public function me(Request $r): JsonResponse
    {
        return response()->json(Present::user($this->user($r)));
    }

    public function update(Request $r): JsonResponse
    {
        $d = $r->validate(['name' => 'sometimes|string|max:80', 'language' => 'sometimes|in:hi,en']);
        $u = $this->user($r);
        $u->update(array_filter(['name' => $d['name'] ?? null, 'preferred_language' => $d['language'] ?? null]));

        return response()->json(Present::user($u));
    }

    public function destroy(Request $r): JsonResponse
    {
        $u = $this->user($r);
        if ($u->orders()->whereIn('status', OrderStatus::open())->exists()) {
            throw new Problem('OPEN_ORDERS', 'You have an order on the way. Delete your account after it is delivered.', 'आपका एक ऑर्डर अभी बाकी है। डिलीवरी के बाद खाता हटाएं।', 409);
        }
        $u->update(['deletion_requested_at' => now()]);
        $u->tokens()->delete();

        return response()->json(['ok' => true]);
    }

    /** Everything we hold about the person, for the "download my data" right. */
    public function export(Request $r): JsonResponse
    {
        $u = $this->user($r);

        return response()->json([
            'profile' => Present::user($u), 'addresses' => $u->addresses->map(fn ($a) => Present::address($a)),
            'orders' => $u->orders()->with('items', 'puja')->get()->map(fn ($o) => Present::order($o)), 'consents' => $this->consentList($u),
        ]);
    }

    private function consentList(User $u): array
    {
        $rows = Consent::where('user_id', $u->id)->get()->keyBy('purpose');

        return array_map(fn ($p) => ['purpose' => $p, 'granted' => (bool) ($rows[$p] ?? null)?->granted_at && ! $rows[$p]->withdrawn_at, 'required' => in_array($p, ['terms', 'privacy'], true)], self::PURPOSES);
    }

    public function consents(Request $r): JsonResponse
    {
        return response()->json($this->consentList($this->user($r)));
    }

    public function setConsent(Request $r): JsonResponse
    {
        $d = $r->validate(['purpose' => 'required|in:order_updates,marketing', 'granted' => 'required|boolean']);
        Consent::updateOrCreate(['user_id' => $this->user($r)->id, 'purpose' => $d['purpose']], $d['granted'] ? ['granted_at' => now(), 'withdrawn_at' => null] : ['withdrawn_at' => now()]);

        return $this->consents($r);
    }

    public function addresses(Request $r): JsonResponse
    {
        return response()->json($this->user($r)->addresses()->with('zone')->orderByDesc('is_default')->latest('id')->get()->map(fn ($a) => Present::address($a)));
    }

    public function saveAddress(Request $r, ?string $id = null): JsonResponse
    {
        $d = $r->validate([
            'label' => 'required|string|max:40', 'contact_name' => 'required|string|max:80', 'contact_phone' => 'required|string', 'house' => 'required|string|max:120',
            'street_area' => 'required|string|max:160', 'landmark' => 'required|string|max:120', 'city' => 'sometimes|string|max:60', 'pincode' => 'required|digits:6',
            'lat' => 'nullable|numeric', 'lng' => 'nullable|numeric', 'is_default' => 'sometimes|boolean',
        ]);
        $d['contact_phone'] = Phone::normalise($d['contact_phone']) ?? throw new Problem('PHONE_INVALID', 'Enter a 10-digit mobile number.', '10 अंकों का मोबाइल नंबर डालें।');
        $d['zone_id'] = ZoneLocator::find($d['lat'] ?? null, $d['lng'] ?? null, $d['pincode'])?->id;
        $u = $this->user($r);
        $a = $id ? ($u->addresses()->where('public_id', $id)->first() ?? $this->missing()) : new Address(['user_id' => $u->id]);
        $first = ! $u->addresses()->exists();
        if ($first || ($d['is_default'] ?? false)) {
            $u->addresses()->update(['is_default' => false]);
            $d['is_default'] = true;
        }
        $a->fill($d)->save();

        return response()->json(Present::address($a->load('zone')), $id ? 200 : 201);
    }

    public function deleteAddress(Request $r, string $id): JsonResponse
    {
        ($this->user($r)->addresses()->where('public_id', $id)->first() ?? $this->missing())->delete();

        return response()->json(['ok' => true]);
    }

    public function registerDevice(Request $r): JsonResponse
    {
        $d = $r->validate(['push_token' => 'required|string|max:200']);
        UserDevice::updateOrCreate(['user_id' => $this->user($r)->id, 'device_id' => $this->device($r)], ['push_token' => $d['push_token'], 'platform' => $r->header('X-Platform'), 'last_seen_at' => now()]);

        return response()->json(['ok' => true]);
    }

    public function notifications(Request $r): JsonResponse
    {
        $q = AppNotification::where('user_id', $this->user($r)->id);

        return response()->json(['unread' => (clone $q)->whereNull('read_at')->count(), 'items' => $q->latest('id')->limit(50)->get()->map(fn ($n) => ['id' => $n->public_id, ...$n->only(['type', 'title_en', 'title_hi', 'body_en', 'body_hi', 'target']), 'read' => (bool) $n->read_at, 'at' => $n->created_at->toIso8601String()])]);
    }

    public function readNotifications(Request $r): JsonResponse
    {
        AppNotification::where('user_id', $this->user($r)->id)->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }
}
