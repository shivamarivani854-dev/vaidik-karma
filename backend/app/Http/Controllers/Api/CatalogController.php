<?php

namespace App\Http\Controllers\Api;

use App\Domain\Catalog\Finder;
use App\Domain\Delivery\Slots;
use App\Domain\Delivery\ZoneLocator;
use App\Domain\Identity\Otp;
use App\Domain\Payments\Payments;
use App\Domain\Shared\Rules;
use App\Http\Present;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Festival;
use App\Models\Pandit;
use App\Models\PanditList;
use App\Models\Product;
use App\Models\Puja;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CatalogController extends ApiController
{
    private const WITH = ['category', 'variants.stock'];

    public function config(): JsonResponse
    {
        $r = Rules::all();

        return response()->json([
            'min_version' => config('vkk.min_app_version'), 'test_mode' => (bool) Otp::testCode(), 'payment' => Payments::gateway()->clientConfig(), 'company' => config('vkk.company'),
            'zones' => Zone::where('is_active', true)->get()->map(fn ($z) => Present::zone($z)),
            'rules' => array_intersect_key($r, array_flip(['discount_rate_bp', 'discount_cap_paise', 'discount_min_order_paise', 'cod_limit_paise', 'cod_fee_paise', 'puja_buffer_minutes', 'issue_window_hours', 'points_release_hours', 'points_expiry_months', 'points_silver_bp', 'points_gold_bp', 'points_platinum_bp', 'tier_gold_orders', 'tier_platinum_orders', 'free_service_limit', 'quote_minutes'])),
        ]);
    }

    public function home(): JsonResponse
    {
        return response()->json([
            'banners' => Banner::live()->orderBy('sort')->get()->map(fn ($b) => ['id' => $b->id, ...$b->only(['title_en', 'title_hi', 'body_en', 'body_hi', 'art', 'target'])]),
            'festivals' => Festival::with('puja')->whereDate('date', '>=', now(config('vkk.timezone'))->toDateString())->orderBy('date')->limit(4)->get()->map(fn ($f) => ['name_en' => $f->name_en, 'name_hi' => $f->name_hi, 'date' => $f->date->toDateString(), 'puja' => $f->puja?->slug]),
            'pujas' => Puja::where('is_active', true)->orderBy('sort')->get()->map(fn ($p) => Present::puja($p)),
            'categories' => $this->categoryRows(),
        ]);
    }

    private function categoryRows()
    {
        return Category::where('is_active', true)->withCount(['products' => fn ($q) => $q->where('is_active', true)])->orderBy('sort')->get()->map(fn ($c) => [...$c->only(['slug', 'name_en', 'name_hi', 'art']), 'count' => $c->products_count]);
    }

    public function pujas(): JsonResponse
    {
        return response()->json(Puja::where('is_active', true)->with('defaultKit.items.variant')->orderBy('sort')->get()->map(fn ($p) => [...Present::puja($p), 'from_paise' => (int) $p->defaultKit?->items->where('is_optional', false)->sum(fn ($i) => $i->default_qty * ($i->variant?->price_paise ?? 0)), 'items_count' => $p->defaultKit?->items->count() ?? 0]));
    }

    public function puja(string $slug): JsonResponse
    {
        $p = Puja::where('slug', $slug)->where('is_active', true)->with('defaultKit.items.variant.product.category', 'defaultKit.items.variant.product.variants.stock', 'defaultKit.items.variant.stock')->first() ?? $this->missing();

        return response()->json([...Present::puja($p), 'kit' => $p->defaultKit ? Present::kit($p->defaultKit) : null]);
    }

    public function categories(): JsonResponse
    {
        return response()->json($this->categoryRows());
    }

    public function products(Request $r): JsonResponse
    {
        $q = Product::where('is_active', true)->with(self::WITH)->whereHas('variants', fn ($v) => $v->where('is_active', true));
        if ($r->filled('category')) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $r->input('category')));
        }
        foreach (array_filter(preg_split('/\s+/u', mb_strtolower(trim((string) $r->input('q'))))) as $word) {
            $q->where('search_text', 'like', '%'.addcslashes($word, '%_\\').'%');
        }
        $page = $q->orderBy('name_en')->cursorPaginate(min(40, max(1, $r->integer('limit', 20))));
        $items = collect($page->items());
        // Nothing with this exact spelling: try what it sounds like.
        $close = $items->isEmpty() && $r->filled('q') && ! $r->filled('cursor');
        if ($close) {
            $items = Finder::bySound((string) $r->input('q'));
        }

        return response()->json(['items' => $items->map(fn ($p) => Present::product($p)), 'next_cursor' => $page->nextCursor()?->encode(), 'close_match' => $close && $items->isNotEmpty()]);
    }

    /** The shop's front page: every category with its first few items, so nothing is hidden behind a long list. */
    public function shelves(): JsonResponse
    {
        return response()->json(Category::where('is_active', true)->orderBy('sort')->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get()
            ->filter(fn ($c) => $c->products_count > 0)->values()
            ->map(fn ($c) => [...$c->only(['slug', 'name_en', 'name_hi', 'art']), 'count' => $c->products_count, 'products' => $c->products()->where('is_active', true)->with(self::WITH)->orderBy('id')->limit(4)->get()->map(fn ($p) => Present::product($p))]));
    }

    public function product(string $id): JsonResponse
    {
        $p = Product::where('public_id', $id)->where('is_active', true)->with(self::WITH)->first() ?? $this->missing();
        $more = Product::where('category_id', $p->category_id)->where('is_active', true)->whereKeyNot($p->id)->with(self::WITH)->limit(6)->get();

        return response()->json([...Present::product($p, true), 'related' => $more->map(fn ($x) => Present::product($x))]);
    }

    public function serviceability(Request $r): JsonResponse
    {
        $d = $r->validate(['lat' => 'nullable|numeric', 'lng' => 'nullable|numeric', 'pincode' => 'nullable|digits:6']);

        return response()->json(['zone' => Present::zone(ZoneLocator::find($d['lat'] ?? null, $d['lng'] ?? null, $d['pincode'] ?? null))]);
    }

    public function slots(Request $r): JsonResponse
    {
        $d = $r->validate(['zone_id' => 'required|integer', 'date' => 'required|date_format:Y-m-d', 'puja_at' => 'nullable|date', 'perishable' => 'nullable']);
        $zone = Zone::where('is_active', true)->find($d['zone_id']) ?? $this->missing();

        return response()->json(Slots::forDay($zone, $d['date'], ! empty($d['puja_at']) ? Carbon::parse($d['puja_at']) : null, $r->boolean('perishable')));
    }

    public function sharedList(string $code): JsonResponse
    {
        $l = PanditList::where('code', strtoupper($code))->with('pandit', 'puja', 'items.variant.product.category', 'items.variant.product.variants.stock', 'items.variant.stock')->first() ?? $this->missing();
        $l->increment('views');

        return response()->json(Present::panditList($l));
    }

    public function pandits(Request $r): JsonResponse
    {
        $q = Pandit::where('status', 'verified')->where('is_listed', true)->with('pujas', 'zones');
        if ($r->filled('puja')) {
            $q->whereHas('pujas', fn ($x) => $x->where('slug', $r->input('puja')));
        }
        if ($r->filled('zone')) {
            $q->whereHas('zones', fn ($x) => $x->where('zones.id', $r->integer('zone')));
        }
        if ($r->filled('language')) {
            $q->whereJsonContains('languages', $r->input('language'));
        }

        return response()->json($q->orderByDesc('experience_years')->limit(50)->get()->map(fn ($p) => Present::panditPublic($p)));
    }

    public function panditProfile(string $id): JsonResponse
    {
        return response()->json(Present::panditPublic(Pandit::where('public_id', $id)->where('status', 'verified')->where('is_listed', true)->first() ?? $this->missing()));
    }
}
