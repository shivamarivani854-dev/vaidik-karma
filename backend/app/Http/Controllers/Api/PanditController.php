<?php

namespace App\Http\Controllers\Api;

use App\Domain\Notifications\Notifier;
use App\Domain\Orders\OrderStatus;
use App\Domain\Pandits\Pandits;
use App\Domain\Points\Points;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Http\Present;
use App\Http\Uploads;
use App\Models\KitTemplate;
use App\Models\Lead;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PanditList;
use App\Models\PointCredit;
use App\Models\ProductVariant;
use App\Models\Puja;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PanditController extends ApiController
{
    private function profileRules(bool $new): array
    {
        $need = $new ? 'required' : 'sometimes';

        return [
            'display_name' => "$need|string|max:80", 'title' => "$need|in:Pandit,Acharya,Purohit,Shastri", 'area' => "$need|string|max:80", 'bio' => 'nullable|string|max:600',
            'experience_years' => "$need|integer|min:0|max:80", 'languages' => "$need|array", 'languages.*' => 'string|max:30', 'pujas' => "$need|array", 'zones' => "$need|array", 'is_listed' => 'sometimes|boolean',
        ];
    }

    private function sync(Pandit $p, array $d): void
    {
        if (isset($d['pujas'])) {
            $p->pujas()->sync(Puja::whereIn('slug', $d['pujas'])->pluck('id'));
        }
        if (isset($d['zones'])) {
            $p->zones()->sync(Zone::whereIn('id', $d['zones'])->pluck('id'));
        }
    }

    public function register(Request $r): JsonResponse
    {
        $d = $r->validate($this->profileRules(true));
        $u = $this->user($r);
        $p = Pandits::register($u, collect($d)->except(['pujas', 'zones'])->all());
        $this->sync($p, $d);
        if (! $u->name) {
            $u->update(['name' => $d['display_name']]);
        }

        return response()->json(Present::user($u->fresh()), 201);
    }

    public function update(Request $r): JsonResponse
    {
        $d = $r->validate($this->profileRules(false));
        $p = $this->pandit($r);
        $p->update(collect($d)->except(['pujas', 'zones'])->all());
        $this->sync($p, $d);

        return response()->json(Present::user($this->user($r)->fresh()));
    }

    public function photo(Request $r): JsonResponse
    {
        $r->validate(['photo' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp']);
        $this->pandit($r)->update(['photo_path' => Uploads::store($r->file('photo'), 'pandits', 'public')]);

        return response()->json(Present::user($this->user($r)->fresh()));
    }

    public function kyc(Request $r): JsonResponse
    {
        $d = $r->validate(['doc_type' => 'required|in:voter_id,driving_licence,passport,masked_aadhaar,pan', 'file' => 'required|file|max:10240|mimes:jpg,jpeg,png,webp,pdf', 'pan' => ['nullable', 'regex:/^[A-Za-z]{5}\d{4}[A-Za-z]$/']]);
        $p = $this->pandit($r);
        $p->kycDocuments()->where('doc_type', $d['doc_type'])->where('status', '!=', 'approved')->delete();
        $p->kycDocuments()->create(['doc_type' => $d['doc_type'], 'file_path' => Uploads::store($r->file('file'), 'kyc'), 'pan_encrypted' => isset($d['pan']) ? strtoupper($d['pan']) : null]);
        if (in_array($p->status, ['applied', 'rejected'], true)) {
            $p->update(['status' => 'under_review', 'status_reason' => null]);
        }

        return response()->json(Present::user($this->user($r)->fresh()));
    }

    /** The code can be changed once. Old shared links keep working because they have their own code. */
    public function changeCode(Request $r): JsonResponse
    {
        $d = $r->validate(['code' => ['required', 'regex:/^[A-Za-z0-9]{5,12}$/']]);
        $p = $this->pandit($r);
        $code = strtoupper($d['code']);
        if ($p->code_changed) {
            throw new Problem('CODE_LOCKED', 'Your code can be changed only once.', 'कोड केवल एक बार बदला जा सकता है।', 409);
        }
        if (ctype_digit($code) || Pandit::where('code', $code)->whereKeyNot($p->id)->exists()) {
            throw new Problem('CODE_TAKEN', 'This code is not available. Try another.', 'यह कोड उपलब्ध नहीं है। दूसरा चुनें।', 409);
        }
        $p->update(['code' => $code, 'code_changed' => true]);

        return response()->json(Present::user($this->user($r)->fresh()));
    }

    public function dashboard(Request $r): JsonResponse
    {
        $p = $this->pandit($r);
        $orders = Order::whereHas('attribution', fn ($q) => $q->where('pandit_id', $p->id))->whereNotNull('placed_at');
        $rules = Rules::all();
        $done = Pandits::referredIn90Days($p);
        $next = match ($p->tier) {
            'silver' => ['tier' => 'gold', 'need' => $rules['tier_gold_orders'], 'rate_bp' => $rules['points_gold_bp']],
            'gold' => ['tier' => 'platinum', 'need' => $rules['tier_platinum_orders'], 'rate_bp' => $rules['points_platinum_bp']],
            default => null,
        };
        $soon = PointCredit::where('pandit_id', $p->id)->where('remaining', '>', 0)->where('expires_at', '<=', now()->addDays(30))->orderBy('expires_at')->get();

        return response()->json([
            'pandit' => Present::panditSelf($p), 'orders_month' => (clone $orders)->where('placed_at', '>=', now(config('vkk.timezone'))->startOfMonth()->utc())->count(), 'orders_90_days' => $done,
            'rate_bp' => $rules["points_{$p->tier}_bp"], 'next_tier' => $next, 'new_bookings' => Lead::where('pandit_id', $p->id)->where('type', 'booking')->whereNull('pandit_response')->whereIn('status', ['new', 'assigned'])->count(),
            'expiring' => $soon->isEmpty() ? null : ['points' => (int) $soon->sum('remaining'), 'at' => $soon->first()->expires_at->toIso8601String()],
            'recent' => (clone $orders)->with('attribution', 'zone', 'puja')->latest('placed_at')->limit(4)->get()->map(fn ($o) => Present::referral($o)),
        ]);
    }

    public function templates(Request $r): JsonResponse
    {
        $p = $this->pandit($r);
        $q = KitTemplate::where('is_active', true)->where(fn ($w) => $w->whereNull('pandit_id')->orWhere('pandit_id', $p->id))->with('puja', 'items.variant.product.category', 'items.variant.product.variants.stock', 'items.variant.stock');
        if ($r->filled('puja')) {
            $q->whereHas('puja', fn ($x) => $x->where('slug', $r->input('puja')));
        }

        return response()->json($q->orderByDesc('pandit_id')->get()->map(fn ($k) => [...Present::kit($k), 'puja' => Present::puja($k->puja)]));
    }

    private function listData(Request $r): array
    {
        return $r->validate(['title' => 'required|string|max:80', 'puja' => 'nullable|string', 'puja_at' => 'nullable|date', 'note' => 'nullable|string|max:300', 'items' => 'required|array|min:1|max:80', 'items.*.variant_id' => 'required|string', 'items.*.qty' => 'required|integer|min:1|max:99', 'save_template' => 'sometimes|boolean']);
    }

    private function writeItems(PanditList $l, array $items): void
    {
        $ids = ProductVariant::whereIn('public_id', array_column($items, 'variant_id'))->pluck('id', 'public_id');
        $l->items()->delete();
        foreach (array_values($items) as $n => $i) {
            if (isset($ids[$i['variant_id']])) {
                $l->items()->create(['variant_id' => $ids[$i['variant_id']], 'qty' => $i['qty'], 'sort' => $n]);
            }
        }
    }

    public function lists(Request $r): JsonResponse
    {
        return response()->json($this->pandit($r)->lists()->with('puja', 'items.variant.product.category', 'items.variant.product.variants.stock', 'items.variant.stock')->withCount('attributions')->latest('id')->limit(50)->get()->map(fn ($l) => Present::panditList($l, true)));
    }

    public function storeList(Request $r): JsonResponse
    {
        $d = $this->listData($r);
        $p = $this->pandit($r);
        if (! $p->canRefer()) {
            throw new Problem('PANDIT_STOPPED', 'Your profile is paused, so you cannot share lists now.', 'आपकी प्रोफ़ाइल रुकी हुई है, इसलिए अभी सूची नहीं भेज सकते।', 403);
        }
        $l = DB::transaction(function () use ($d, $p) {
            do {
                $code = substr(str_shuffle('ABCDEFGHJKMNPQRSTUVWXYZ23456789'), 0, 6);
            } while (PanditList::where('code', $code)->exists());
            $puja = Puja::where('slug', $d['puja'] ?? '')->first();
            $l = $p->lists()->create(['code' => $code, 'title' => $d['title'], 'note' => $d['note'] ?? null, 'puja_id' => $puja?->id, 'puja_at' => $d['puja_at'] ?? null, 'expires_at' => now()->addDays(60)]);
            $this->writeItems($l, $d['items']);
            if (! empty($d['save_template']) && $puja) {
                $k = KitTemplate::create(['puja_id' => $puja->id, 'pandit_id' => $p->id, 'name_en' => $d['title'], 'name_hi' => $d['title']]);
                foreach ($l->items as $i) {
                    $k->items()->create(['variant_id' => $i->variant_id, 'default_qty' => $i->qty, 'sort' => $i->sort]);
                }
            }

            return $l;
        });

        return response()->json(Present::panditList($l->refresh(), true), 201);
    }

    private function ownList(Request $r, string $id): PanditList
    {
        return $this->pandit($r)->lists()->where('public_id', $id)->first() ?? $this->missing();
    }

    public function showList(Request $r, string $id): JsonResponse
    {
        return response()->json(Present::panditList($this->ownList($r, $id), true));
    }

    public function updateList(Request $r, string $id): JsonResponse
    {
        $d = $this->listData($r);
        $l = $this->ownList($r, $id);
        $l->update(['title' => $d['title'], 'note' => $d['note'] ?? null, 'puja_at' => $d['puja_at'] ?? null]);
        $this->writeItems($l, $d['items']);

        return response()->json(Present::panditList($l->refresh(), true));
    }

    public function closeList(Request $r, string $id): JsonResponse
    {
        $this->ownList($r, $id)->update(['status' => 'closed']);

        return response()->json(['ok' => true]);
    }

    public function referrals(Request $r): JsonResponse
    {
        $p = $this->pandit($r);
        $page = Order::whereHas('attribution', fn ($q) => $q->where('pandit_id', $p->id))->where('status', '!=', OrderStatus::PendingPayment)->whereNotNull('placed_at')->with('attribution', 'zone', 'puja')->latest('id')->cursorPaginate(20);

        return response()->json(['items' => collect($page->items())->map(fn ($o) => Present::referral($o)), 'next_cursor' => $page->nextCursor()?->encode()]);
    }

    public function wallet(Request $r): JsonResponse
    {
        $p = $this->pandit($r);
        $w = $p->wallet;

        return response()->json([
            'pending' => (int) ($w?->pending ?? 0), 'held' => (int) ($w?->held ?? 0), 'available' => (int) ($w?->available ?? 0), 'lifetime_earned' => (int) ($w?->lifetime_earned ?? 0), 'lifetime_spent' => (int) ($w?->lifetime_spent ?? 0),
            'benefit_year_paise' => Points::benefitThisYear($p), 'benefit_limit_paise' => Rules::get('benefit_limit_paise'),
            // Rows that only move points between buckets are shown once, as the points becoming available.
            'entries' => $p->ledger()->with('order:id,public_no')->whereNotIn('entry_type', ['hold', 'unhold'])
                // Once an order's points are ready, its waiting row has done its job.
                ->where(fn ($q) => $q->where('entry_type', '!=', 'earn')->orWhereNotIn('order_id', $p->ledger()->where('entry_type', 'release')->select('order_id')))->where(fn ($q) => $q->where('entry_type', '!=', 'release')->orWhere('bucket', 'available'))->latest('id')->limit(100)->get()
                ->map(fn ($e) => ['id' => $e->id, 'type' => $e->entry_type, 'points' => (int) $e->points, 'bucket' => $e->bucket, 'order' => $e->order?->public_no, 'reason' => $e->reason, 'at' => $e->created_at->toIso8601String()]),
        ]);
    }

    public function bookings(Request $r): JsonResponse
    {
        return response()->json(Lead::where('pandit_id', $this->pandit($r)->id)->where('type', 'booking')->with('puja', 'user')->latest('id')->limit(50)->get()->map(fn ($l) => Present::lead($l, true)));
    }

    public function answerBooking(Request $r, string $id, string $answer): JsonResponse
    {
        $l = Lead::where('pandit_id', $this->pandit($r)->id)->where('type', 'booking')->where('public_id', $id)->with('user')->first() ?? $this->missing();
        if ($l->pandit_response) {
            throw new Problem('ALREADY_ANSWERED', 'You have already answered this request.', 'आप इसका जवाब दे चुके हैं।', 409);
        }
        $l->update(['pandit_response' => $answer === 'accept' ? 'accepted' : 'declined']);
        Notifier::bookingAnswered($l);

        return response()->json(Present::lead($l, true));
    }
}
