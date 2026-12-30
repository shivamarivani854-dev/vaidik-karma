<?php

namespace App\Domain\Orders;

use App\Domain\Delivery\Slots;
use App\Domain\Points\BenefitLimit;
use App\Domain\Pricing\PriceCalculator;
use App\Domain\Referral\Attribution;
use App\Domain\Shared\Money;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Address;
use App\Models\Campaign;
use App\Models\Cart;
use App\Models\Pandit;
use App\Models\Quote;
use App\Models\SlotTemplate;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Carbon;

/**
 * Prices an order and lists everything that stops it from being placed.
 * The preview screen and the final "place order" both use this, so they can never disagree.
 */
class Checkout
{
    /** @var array<int, array> */
    public array $lines = [];

    /** @var array<int, Problem> */
    public array $problems = [];

    public array $price = [];

    public ?Address $address = null;

    public ?Zone $zone = null;

    public ?SlotTemplate $slot = null;

    public ?string $slotDate = null;

    public ?Carbon $pujaAt = null;

    public ?int $pujaId = null;

    public ?Pandit $pandit = null;

    public ?string $panditSource = null;

    public ?int $listId = null;

    public array $flags = [];

    public ?Pandit $spender = null;

    public ?Quote $quote = null;

    public ?Campaign $campaign = null;

    public bool $codAllowed = true;

    public ?string $codReason = null;

    public bool $perishable = false;

    public string $payment = 'online';

    public array $rules;

    public int $ruleVersionId;

    public function __construct(public User $user, public Cart $cart, array $in)
    {
        $version = Rules::version();
        $this->rules = [...Rules::DEFAULTS, ...$version->rules];
        $this->ruleVersionId = $version->id;
        $this->payment = $in['payment_method'] ?? 'online';

        if (! empty($in['quote_id'])) {
            $this->loadQuote($in['quote_id'], $in['quote_items'] ?? null);
        } else {
            $this->loadCart();
        }
        if (! $this->lines) {
            $this->fail('CART_EMPTY', 'Your cart is empty.', 'आपका कार्ट खाली है।');
        }
        $this->pujaAt = ! empty($in['puja_at']) ? Carbon::parse($in['puja_at'])->utc() : $this->quote?->upload->puja_at;
        $this->loadAddress($in['address_id'] ?? null);
        $this->loadPandit();
        $this->loadPrice((int) ($in['use_points'] ?? 0));
        $this->loadSlot($in['slot_id'] ?? null, $in['slot_date'] ?? null);
    }

    private function fail(string $code, string $en, string $hi, int $status = 422, array $extra = []): void
    {
        $this->problems[] = new Problem($code, $en, $hi, $status, $extra);
    }

    private function loadCart(): void
    {
        $this->pujaId = $this->cart->puja_id;
        $this->listId = $this->cart->source_list_id;
        $this->cart->load('items.variant.product.category', 'items.variant.stock');
        foreach ($this->cart->items as $i) {
            $v = $i->variant;
            $can = $v?->sellable() ?? 0;
            if ($can < $i->qty) {
                $this->fail('OUT_OF_STOCK', $can ? "Only {$can} left of {$v->product->name_en}." : "{$v?->product?->name_en} is not available right now.", $can ? "{$v->product->name_hi} के केवल {$can} बचे हैं।" : "{$v?->product?->name_hi} अभी उपलब्ध नहीं है।", 409, ['variant_id' => $v?->public_id, 'sellable' => $can]);
            }
            $this->addLine($v, $i->qty, $v->price_paise);
        }
    }

    private function loadQuote(string $id, ?array $edits): void
    {
        $this->quote = Quote::where('public_id', $id)->whereHas('upload', fn ($q) => $q->where('user_id', $this->user->id))->with('items.variant.product.category', 'items.variant.stock', 'upload')->first();
        if (! $this->quote || ! $this->quote->isOpen()) {
            throw new Problem('QUOTE_EXPIRED', 'This quote has expired. Ask for a new one.', 'इस कोटेशन का समय निकल गया। नया मांगें।', 409);
        }
        $this->pujaId = $this->quote->upload->puja_id;
        $edits = $edits === null ? null : collect($edits)->pluck('qty', 'id');
        foreach ($this->quote->items as $q) {
            if ($q->availability === 'unavailable') {
                continue;
            }
            $qty = $edits === null ? $q->qty : (int) ($edits[$q->id] ?? 0);
            if ($qty > 0) {
                $this->addLine($q->variant, $qty, $q->unit_price_paise, $q->raw_text);
            }
        }
    }

    private function addLine($v, int $qty, int $price, ?string $raw = null): void
    {
        $c = $v?->product->category;
        $this->perishable = $this->perishable || ($v?->product->is_perishable ?? false);
        $this->lines[] = [
            'variant' => $v,
            'name_en' => $v?->product->name_en ?? $raw,
            'name_hi' => $v?->product->name_hi ?? $raw,
            'qty' => $qty,
            'price_paise' => $price,
            'mrp_paise' => max($price, $v?->mrp_paise ?? $price),
            'discount_bp' => $v && $v->product->discountable ? ($c->discount_rate_bp ?? $this->rules['discount_rate_bp']) : 0,
            'points_override' => $v ? $c->points_rate_bp : 0,
            'points_bp' => 0,
        ];
    }

    private function loadAddress(?string $id): void
    {
        $this->address = $id ? Address::where('user_id', $this->user->id)->where('public_id', $id)->first() : null;
        if (! $this->address) {
            $this->fail('ADDRESS_REQUIRED', 'Choose a delivery address.', 'डिलीवरी का पता चुनें।');

            return;
        }
        $this->zone = $this->address->zone;
        if (! $this->zone || ! $this->zone->is_active) {
            $this->zone = null;
            $this->fail('NOT_SERVICEABLE', 'We do not deliver to this address yet.', 'इस पते पर अभी डिलीवरी नहीं होती।');
        }
    }

    private function loadPandit(): void
    {
        if ($this->cart->mode === 'pandit') {
            $this->spender = $this->user->pandit;

            return;
        }
        [$this->pandit, $this->panditSource] = Attribution::forCart($this->cart);
        if ($this->quote?->upload->pandit_id && ! $this->cart->pandit_id && ! $this->cart->pandit_removed) {
            [$this->pandit, $this->panditSource] = [$this->quote->upload->pandit, 'quote'];
        }
        if ($this->pandit) {
            $check = Attribution::selfReferral($this->pandit, $this->user, $this->address);
            $this->flags = $check['flags'];
            if ($check['blocked']) {
                $this->pandit = $this->panditSource = null;
            }
        }
        if ($this->pandit) {
            $rate = Attribution::pointsRate($this->pandit, $this->rules);
            foreach ($this->lines as &$l) {
                $l['points_bp'] = $l['points_override'] ?? $rate;
            }
            $this->campaign = Campaign::where('is_active', true)->where('starts_at', '<=', now())->where('ends_at', '>=', now())->whereColumn('used_points', '<', 'budget_points')->orderByDesc('multiplier')->first();
        }
    }

    private function loadPrice(int $usePoints): void
    {
        if ($usePoints > 0) {
            $have = $this->spender?->isVerified() ? (int) ($this->spender->wallet?->available ?? 0) : 0;
            $usePoints = min($usePoints, max(0, $have));
            if ($this->spender && BenefitLimit::reached($this->spender, $usePoints, $this->rules)) {
                $this->fail('PAN_REQUIRED', 'Add your PAN to spend more points this year.', 'इस साल और अंक खर्च करने के लिए अपना PAN जोड़ें।');
            }
        }
        $calc = fn (bool $cod) => PriceCalculator::calculate($this->lines, [
            'has_pandit' => (bool) $this->pandit,
            'delivery_fee_paise' => $this->zone?->delivery_fee_paise ?? 0,
            'free_above_paise' => $this->zone?->free_above_paise ?? PHP_INT_MAX,
            'cod' => $cod,
            'points_to_use' => $usePoints,
            'multiplier' => $this->campaign?->multiplier ?? 1,
        ], $this->rules);

        $withCod = $calc(true);
        if ($withCod['total_paise'] > $this->rules['cod_limit_paise']) {
            $this->codAllowed = false;
            $this->codReason = 'over_limit';
        } elseif ($this->user->cod_refusals >= $this->rules['cod_max_refusals']) {
            $this->codAllowed = false;
            $this->codReason = 'refusals';
        }
        if ($this->payment === 'cod' && ! $this->codAllowed) {
            $this->fail('COD_NOT_ALLOWED', 'Cash on delivery is not available for this order. Pay online instead.', 'इस ऑर्डर पर कैश ऑन डिलीवरी नहीं है। ऑनलाइन भुगतान करें।');
        }
        $this->price = $this->payment === 'cod' ? $withCod : $calc(false);

        if ($this->campaign) {
            // The bonus stops at the budget; the base rate always applies.
            $bonus = min($this->price['points_earned'] - $this->price['points_base'], $this->campaign->budget_points - $this->campaign->used_points);
            $this->price['points_earned'] = $this->price['points_base'] + max(0, $bonus);
        }
        if ($this->zone && $this->lines && $this->price['subtotal_paise'] < $this->zone->min_order_paise) {
            $min = Money::format($this->zone->min_order_paise);
            $this->fail('BELOW_MINIMUM', "The minimum order here is {$min}.", "यहाँ कम से कम {$min} का ऑर्डर चाहिए।", 422, ['min_order_paise' => $this->zone->min_order_paise]);
        }
    }

    private function loadSlot(?int $id, ?string $date): void
    {
        $this->slot = $id ? SlotTemplate::where('is_active', true)->find($id) : null;
        $this->slotDate = $date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : null;
        if (! $this->slot || ! $this->slotDate) {
            $this->slot = null;
            $this->fail('SLOT_REQUIRED', 'Choose a delivery time.', 'डिलीवरी का समय चुनें।');

            return;
        }
        [$start, $end] = Slots::times($this->slotDate, $this->slot);
        if (Slots::whyNot($start, $end, $this->pujaAt, $this->perishable, now(), $this->rules)) {
            $this->fail('SLOT_NOT_VALID', 'This delivery time no longer works. Pick another one.', 'यह डिलीवरी समय अब संभव नहीं है। दूसरा चुनें।', 409);
        }
    }

    public function throwIfBlocked(): void
    {
        if ($this->problems) {
            throw $this->problems[0];
        }
    }

    public function toArray(): array
    {
        $p = $this->price;
        unset($p['lines'], $p['points_base']);
        if ($this->cart->mode !== 'pandit') {
            unset($p['points_earned']); // the customer never sees what the Pandit earns
        }

        return [
            ...$p,
            'items_count' => array_sum(array_column($this->lines, 'qty')),
            'perishable' => $this->perishable,
            'pandit' => $this->pandit ? ['name' => $this->pandit->title.' '.$this->pandit->display_name, 'area' => $this->pandit->area, 'verified' => $this->pandit->isVerified(), 'source' => $this->panditSource] : null,
            'discount_min_order_paise' => $this->rules['discount_min_order_paise'],
            'free_above_paise' => $this->zone?->free_above_paise,
            'cod_allowed' => $this->codAllowed,
            'cod_reason' => $this->codReason,
            'cod_limit_paise' => $this->rules['cod_limit_paise'],
            'points_available' => $this->spender?->isVerified() ? max(0, (int) ($this->spender->wallet?->available ?? 0)) : null,
            'problems' => array_map(fn (Problem $x) => ['code' => $x->problemCode, 'message_en' => $x->getMessage(), 'message_hi' => $x->hi, ...$x->extra], $this->problems),
        ];
    }
}
