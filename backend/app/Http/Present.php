<?php

namespace App\Http;

use App\Domain\Pricing\PriceCalculator;
use App\Domain\Referral\Attribution;
use App\Domain\Shared\Rules;
use App\Models\Address;
use App\Models\Cart;
use App\Models\KitTemplate;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PanditList;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Puja;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\Storage;

/** The one place that decides what the app is allowed to see. Text comes in both languages so the app can switch instantly. */
class Present
{
    public static function user(User $u): array
    {
        return [
            'id' => $u->public_id, 'phone' => $u->phone, 'name' => $u->name, 'language' => $u->preferred_language,
            'pandit' => $u->pandit ? self::panditSelf($u->pandit) : null,
            'deletion_requested' => (bool) $u->deletion_requested_at,
        ];
    }

    public static function variant(ProductVariant $v): array
    {
        return [
            'id' => $v->public_id, 'label_en' => $v->label_en, 'label_hi' => $v->label_hi,
            'price_paise' => $v->price_paise, 'mrp_paise' => $v->mrp_paise, 'sellable' => $v->sellable(),
        ];
    }

    public static function product(Product $p, bool $full = false): array
    {
        $out = [
            'id' => $p->public_id, 'name_en' => $p->name_en, 'name_hi' => $p->name_hi, 'art' => $p->art, 'image' => $p->imageUrl(),
            'category' => $p->category->slug, 'is_perishable' => $p->is_perishable,
            'variants' => $p->variants->where('is_active', true)->values()->map(fn ($v) => self::variant($v->setRelation('product', $p)))->all(),
        ];

        return $full ? $out + [
            'description_en' => $p->description_en, 'description_hi' => $p->description_hi, 'is_food' => $p->is_food,
            'manufacturer' => $p->manufacturer, 'country_of_origin' => $p->country_of_origin, 'shelf_life_days' => $p->shelf_life_days,
            'gst_rate_bp' => $p->gst_rate_bp, 'hsn_code' => $p->hsn_code, 'certificate_no' => $p->certificate_no,
            'low30' => PriceHistory::whereIn('variant_id', $p->variants->pluck('id'))->where('effective_from', '>=', now()->subDays(30))
                ->selectRaw('variant_id, min(price_paise) as low')->groupBy('variant_id')->get()
                ->mapWithKeys(fn ($r) => [$p->variants->firstWhere('id', $r->variant_id)->public_id => (int) $r->low])->all() ?: (object) [],
        ] : $out;
    }

    /** One line of a kit, list or cart: the product, the chosen variant and its siblings. */
    public static function line(?ProductVariant $v, int $qty, array $extra = []): array
    {
        return ['product' => $v ? self::product($v->product) : null, 'variant_id' => $v?->public_id, 'qty' => $qty, ...$extra];
    }

    public static function puja(Puja $p): array
    {
        return [
            'slug' => $p->slug, 'name_en' => $p->name_en, 'name_hi' => $p->name_hi, 'description_en' => $p->description_en,
            'description_hi' => $p->description_hi, 'art' => $p->art, 'is_solemn' => $p->is_solemn,
        ];
    }

    public static function kit(KitTemplate $k): array
    {
        return [
            'id' => $k->public_id, 'name_en' => $k->name_en, 'name_hi' => $k->name_hi, 'serves' => $k->serves, 'mine' => (bool) $k->pandit_id,
            'items' => $k->items->filter(fn ($i) => $i->variant)->values()->map(fn ($i) => self::line($i->variant, $i->default_qty, ['optional' => $i->is_optional]))->all(),
        ];
    }

    public static function zone(?Zone $z): ?array
    {
        return $z ? ['id' => $z->id, 'name_en' => $z->name_en, 'name_hi' => $z->name_hi, 'delivery_fee_paise' => $z->delivery_fee_paise, 'min_order_paise' => $z->min_order_paise, 'free_above_paise' => $z->free_above_paise, 'paused_reason' => $z->paused_reason] : null;
    }

    public static function address(Address $a): array
    {
        return [
            'id' => $a->public_id, ...$a->only(['label', 'contact_name', 'contact_phone', 'house', 'street_area', 'landmark', 'city', 'pincode', 'lat', 'lng', 'is_default']),
            'zone' => self::zone($a->zone?->is_active ? $a->zone : null),
        ];
    }

    public static function cart(Cart $c): array
    {
        $c->load('items.variant.product.category', 'items.variant.product.variants.stock', 'items.variant.stock', 'puja', 'sourceList');
        [$pandit, $source] = Attribution::forCart($c);
        $changes = [];
        foreach ($c->items as $i) {
            if ($i->seen_price_paise !== null && $i->seen_price_paise !== $i->variant->price_paise) {
                $changes[] = ['variant_id' => $i->variant->public_id, 'old_paise' => $i->seen_price_paise, 'new_paise' => $i->variant->price_paise];
            }
        }

        return [
            'items' => $c->items->map(fn ($i) => self::line($i->variant, $i->qty))->all(),
            'puja' => $c->puja ? self::puja($c->puja) : null,
            'pandit' => $pandit ? [...self::panditMasked($pandit), 'source' => $source] : null,
            'list' => $c->sourceList?->only(['code', 'title']),
            'price_changes' => $changes,
        ];
    }

    /** What anyone may see when a code is checked: a name and an area, never a number. */
    public static function panditMasked(Pandit $p): array
    {
        return ['id' => $p->public_id, 'name' => $p->title.' '.$p->display_name, 'area' => $p->area, 'verified' => $p->isVerified()];
    }

    public static function panditPublic(Pandit $p): array
    {
        return [
            ...self::panditMasked($p), 'photo' => $p->photoUrl(), 'bio' => $p->bio, 'experience_years' => $p->experience_years, 'languages' => $p->languages ?? [],
            'pujas' => $p->pujas->map(fn ($x) => self::puja($x))->all(),
            'zones' => $p->zones->map(fn ($z) => ['id' => $z->id, 'name_en' => $z->name_en, 'name_hi' => $z->name_hi])->all(),
        ];
    }

    public static function panditSelf(Pandit $p): array
    {
        $p->loadMissing('pujas', 'zones', 'kycDocuments', 'wallet');

        return [
            ...self::panditPublic($p), 'display_name' => $p->display_name, 'title' => $p->title, 'code' => $p->code, 'code_changed' => $p->code_changed,
            'status' => $p->status, 'status_reason' => $p->status_reason, 'tier' => $p->tier, 'is_listed' => $p->is_listed,
            'kyc' => $p->kycDocuments->map(fn ($d) => $d->only(['doc_type', 'status', 'reason']))->all(),
            'has_pan' => $p->kycDocuments->contains(fn ($d) => $d->getRawOriginal('pan_encrypted') !== null),
            'wallet' => ['pending' => (int) ($p->wallet?->pending ?? 0), 'held' => (int) ($p->wallet?->held ?? 0), 'available' => (int) ($p->wallet?->available ?? 0)],
        ];
    }

    public static function panditList(PanditList $l, bool $owner = false): array
    {
        $lines = $l->items->filter(fn ($i) => $i->variant)->values();
        $out = [
            'code' => $l->code, 'title' => $l->title, 'note' => $l->note, 'puja' => $l->puja ? self::puja($l->puja) : null, 'puja_at' => $l->puja_at?->toIso8601String(),
            'open' => $l->isOpen(), 'url' => url('/l/'.$l->code),
            'items' => $lines->map(fn ($i) => self::line($i->variant, $i->qty))->all(),
        ];

        return $owner ? $out + ['id' => $l->public_id, 'views' => $l->views, 'orders' => $l->attributions_count ?? $l->attributions()->count(), 'created_at' => $l->created_at->toIso8601String()] : $out + ['pandit' => self::panditMasked($l->pandit)];
    }

    public static function orderCard(Order $o): array
    {
        return [
            'id' => $o->public_id, 'number' => $o->public_no, 'status' => $o->status->value, 'total_paise' => (int) $o->total_paise,
            'puja' => $o->puja ? self::puja($o->puja) : null, 'puja_at' => $o->puja_at?->toIso8601String(),
            'slot_starts_at' => $o->slot_starts_at->toIso8601String(), 'slot_ends_at' => $o->slot_ends_at->toIso8601String(),
            'items_count' => (int) $o->items->where('status', '!=', 'removed')->sum('qty'), 'arts' => $o->items->pluck('art')->filter()->unique()->take(4)->values()->all(),
            'created_at' => $o->created_at->toIso8601String(), 'mode' => $o->mode,
        ];
    }

    public static function order(Order $o): array
    {
        $o->loadMissing('items', 'history', 'issues', 'refunds', 'delivery', 'attribution.pandit', 'puja', 'payments');

        return [
            ...self::orderCard($o),
            ...collect($o->only(['mrp_total_paise', 'subtotal_paise', 'discount_paise', 'delivery_fee_paise', 'cod_fee_paise', 'points_paise', 'refunded_paise']))->map(fn ($v) => (int) $v)->all(),
            'payment_method' => $o->payment_method, 'address' => $o->address_snapshot,
            'items' => $o->items->map(fn ($i) => ['id' => $i->id, ...$i->only(['name_en', 'name_hi', 'label_en', 'label_hi', 'art', 'qty', 'unit_price_paise', 'line_total_paise', 'status'])])->all(),
            'timeline' => $o->history->map(fn ($h) => ['status' => $h->to, 'at' => $h->created_at->toIso8601String()])->all(),
            'pandit' => $o->attribution ? self::panditMasked($o->attribution->pandit) : null,
            'delivery_code' => $o->status->value === 'out_for_delivery' ? $o->delivery?->otp_encrypted : null,
            'can_cancel' => $o->status->customerCanCancel(),
            'can_report' => in_array($o->status->value, ['delivered', 'issue_reported'], true) && $o->delivered_at?->copy()->addHours(Rules::get('issue_window_hours'))->isFuture(),
            'issues' => $o->issues->map(fn ($i) => $i->only(['type', 'note', 'status', 'resolution', 'amount_paise']))->all(),
            'refunds' => $o->refunds->where('reason', '!=', 'Paid twice')->values()->map(fn ($r) => ['amount_paise' => (int) $r->amount_paise, 'status' => $r->status === 'processed' ? 'processed' : 'pending'])->all(),
            'has_invoice' => $o->invoices()->where('type', 'invoice')->exists(),
        ];
    }

    /** A Pandit sees a first name, an area and a value. Never a phone number or an address. */
    public static function referral(Order $o): array
    {
        $a = $o->address_snapshot;

        return [
            'number' => $o->public_no, 'customer' => strtok((string) $a['contact_name'], ' '), 'area' => $o->zone->name_en, 'area_hi' => $o->zone->name_hi,
            'puja' => $o->puja ? self::puja($o->puja) : null, 'value_paise' => (int) ($o->subtotal_paise - $o->discount_paise), 'points' => (int) $o->attribution->points,
            'status' => $o->status->value, 'under_review' => ! empty($o->attribution->flags), 'placed_at' => $o->placed_at?->toIso8601String(), 'source' => $o->attribution->source,
        ];
    }

    public static function upload(ListUpload $u, bool $full = false): array
    {
        $q = $u->liveQuote();
        $out = [
            'id' => $u->public_id, 'status' => $u->status, 'status_reason' => $u->status_reason, 'puja' => $u->puja ? self::puja($u->puja) : null, 'puja_at' => $u->puja_at?->toIso8601String(),
            'note' => $u->note, 'pandit' => $u->pandit ? self::panditMasked($u->pandit) : null, 'due_at' => $u->sla_due_at?->toIso8601String(), 'created_at' => $u->created_at->toIso8601String(),
            'files' => count($u->files), 'quote_total_paise' => $q ? (int) $q->items->where('availability', '!=', 'unavailable')->sum(fn ($i) => $i->qty * $i->unit_price_paise) : null,
        ];
        if ($full) {
            $q?->load('items.variant.product.category', 'items.variant.product.variants.stock');
            $out['file_urls'] = array_map(fn ($f) => Storage::disk('local')->temporaryUrl($f, now()->addMinutes(10)), $u->files);
            $out['quote'] = $q ? [
                'id' => $q->public_id, 'open' => $q->isOpen(), 'status' => $q->status, 'note' => $q->note, 'valid_until' => $q->valid_until?->toIso8601String(),
                'items' => $q->items->map(fn ($i) => ['id' => $i->id, 'raw_text' => $i->raw_text, 'name_en' => $i->variant?->product->name_en ?? $i->raw_text, 'name_hi' => $i->variant?->product->name_hi ?? $i->raw_text, 'label_en' => $i->variant?->label_en, 'label_hi' => $i->variant?->label_hi, 'art' => $i->variant?->product->art, 'qty' => $i->qty, 'unit_price_paise' => (int) $i->unit_price_paise, 'availability' => $i->availability, 'note' => $i->note])->all(),
            ] : null;
        }

        return $out;
    }

    public static function lead(Lead $l, bool $forPandit = false): array
    {
        return [
            'id' => $l->public_id, 'type' => $l->type, 'status' => $l->status, 'puja' => $l->puja ? self::puja($l->puja) : null, 'preferred_at' => $l->preferred_at?->toIso8601String(),
            'area' => $l->area, 'pandit_response' => $l->pandit_response, 'due_at' => $l->sla_due_at?->toIso8601String(), 'created_at' => $l->created_at->toIso8601String(),
            ...($forPandit ? ['customer' => strtok((string) $l->user->name, ' ') ?: 'Yajman', 'note' => $l->details['note'] ?? null] : ['pandit' => $l->pandit ? self::panditMasked($l->pandit) : null]),
        ];
    }

    public static function ticket(Ticket $t, bool $full = false): array
    {
        return [
            'id' => $t->public_id, 'number' => $t->number, 'category' => $t->category, 'subject' => $t->subject, 'status' => $t->status, 'created_at' => $t->created_at->toIso8601String(),
            ...($full ? ['messages' => $t->messages->map(fn ($m) => ['from' => $m->author, 'body' => $m->body, 'at' => $m->created_at->toIso8601String()])->all()] : []),
        ];
    }

    public static function invoiceRows(Order $o): array
    {
        return $o->items->where('status', '!=', 'removed')->map(fn ($i) => $i->toArray() + ['tax_paise' => PriceCalculator::taxInside($i->line_total_paise, $i->gst_rate_bp)])->all();
    }
}
