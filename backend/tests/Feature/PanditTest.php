<?php

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Pandits\Pandits;
use App\Domain\Points\Points;
use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\Admin;
use App\Models\Campaign;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointAdjustment;
use App\Models\PointLedger;
use App\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

afterEach(fn () => expect(Points::mismatches())->toBe([])); // the ledger and the wallets always agree

function referred(Pandit $p, string $buyer = '+919999911111', string $device = 'device-a'): Order
{
    login(person($buyer), $device);
    $in = kitCheckout();
    test()->postJson('/api/v1/cart/pandit', ['code' => $p->code])->assertOk();

    return paid(place($in));
}

test('points wait until 48 hours after delivery, then become spendable', function () {
    $p = pandit();
    $o = referred($p);
    $n = $o->attribution->points;
    expect($n)->toBeGreaterThan(0)->and($p->wallet()->first()->pending)->toEqual($n);
    delivered($o);
    $this->travel(47)->hours();
    OrderFlow::completeDue();
    expect($p->wallet()->first()->available)->toEqual(0);
    $this->travel(2)->hours();
    OrderFlow::completeDue();
    Points::release($o->refresh()); // a repeat changes nothing
    expect($p->wallet()->first()->only(['pending', 'available']))->toEqual(['pending' => 0, 'available' => $n]);
});

test('the customer sees a masked name and never the points', function () {
    $p = pandit();
    login(person());
    $in = kitCheckout();
    $r = $this->postJson('/api/v1/cart/pandit', ['code' => '98390 11111'])->assertOk();
    expect($r->json('pandit.name'))->toBe('Acharya Ram Shukla')->and($r->content())->not->toContain('9839011111');
    $this->postJson('/api/v1/checkout/preview', $in)->assertJsonMissingPath('points_earned');
});

test('the Pandit never sees the customer’s number or address', function () {
    $p = pandit();
    referred($p);
    login($p->user, 'device-p');
    $body = $this->getJson('/api/v1/pandit/referrals')->assertOk()->assertJsonPath('items.0.customer', 'Anita')->content();
    expect($body)->not->toContain('9999911111')->not->toContain('Vipul Khand');
});

test('points of an unverified Pandit are held until approval', function () {
    $p = pandit(status: 'under_review');
    $o = delivered(referred($p));
    $this->travel(49)->hours();
    OrderFlow::completeDue();
    expect($p->wallet()->first()->held)->toEqual($o->attribution->points)->and($p->wallet()->first()->available)->toEqual(0);
    Pandits::verify($p, null);
    expect($p->wallet()->first()->only(['held', 'available']))->toEqual(['held' => 0, 'available' => $o->attribution->points]);
});

test('cancelling takes the points back', function () {
    $p = pandit();
    $o = referred($p);
    $this->postJson("/api/v1/orders/{$o->public_id}/cancel")->assertOk();
    expect($p->wallet()->first()->pending)->toEqual(0);
});

test('a part refund takes back a matching part of the points', function () {
    $p = pandit();
    $o = delivered(referred($p));
    $issue = OrderFlow::reportIssue($o, ['type' => 'damaged']);
    $net = $o->subtotal_paise - $o->discount_paise;
    OrderFlow::resolveIssue($issue, 'refunded', intdiv($net, 2), null);
    $n = $o->attribution->points;
    expect($o->refresh()->status)->toBe(S::Completed)->and($p->wallet()->first()->available)->toEqual($n - intdiv($n * intdiv($net, 2), $net));
});

test('a Pandit gets nothing for his own order', function () {
    $p = pandit();
    login($p->user);
    kitCheckout();
    $this->postJson('/api/v1/cart/pandit', ['code' => 'RAM108'])->assertJsonPath('code', 'SELF_REFERRAL');
    // Another account, but the parcel goes to the Pandit's own number.
    login(person('+919999944444'), 'device-c');
    $in = kitCheckout(over: ['address_id' => address(['contact_phone' => '9839011111'])]);
    $this->postJson('/api/v1/cart/pandit', ['code' => 'RAM108'])->assertOk();
    $this->postJson('/api/v1/checkout/preview', $in)->assertJsonPath('pandit', null)->assertJsonPath('discount_paise', 0);
});

test('an order to the Pandit’s home address holds the points for review', function () {
    $p = pandit();
    login($p->user, 'device-p');
    address();
    $o = referred($p);
    expect($o->attribution->flags)->toBe(['same_address'])->and($p->wallet()->first()->held)->toEqual($o->attribution->points);
});

test('a typed code beats the list link, and the last Pandit is remembered for 90 days', function () {
    $a = pandit();
    $b = pandit('+919839022222', code: 'SHYAM21');
    $list = $a->lists()->create(['code' => 'ABC234', 'title' => 'Katha']);
    $list->items()->create(['variant_id' => ProductVariant::where('sku', 'GHEE-2')->value('id'), 'qty' => 1]);
    login(person());
    $this->postJson('/api/v1/cart/from-list', ['code' => 'abc234'])->assertJsonPath('pandit.source', 'list');
    $this->postJson('/api/v1/cart/pandit', ['code' => 'SHYAM21'])->assertJsonPath('pandit.source', 'typed');
    $o = referred($b);
    expect($o->attribution->pandit_id)->toBe($b->id);
    $this->getJson('/api/v1/cart')->assertJsonPath('pandit.source', 'remembered');
    $this->deleteJson('/api/v1/cart/pandit')->assertJsonPath('pandit', null);
    $this->travel(91)->days();
    $this->user = null;
    Cart::query()->update(['pandit_removed' => false]);
    $this->getJson('/api/v1/cart')->assertJsonPath('pandit', null);
});

test('guessing codes is blocked after five tries', function () {
    login(person());
    foreach (range(1, 5) as $_) {
        $this->postJson('/api/v1/cart/pandit', ['code' => 'NOPE1'])->assertJsonPath('code', 'PANDIT_CODE_INVALID');
    }
    $this->postJson('/api/v1/cart/pandit', ['code' => 'NOPE1'])->assertStatus(429);
});

test('points pay for a Pandit order, and come back if it is cancelled', function () {
    $p = pandit();
    Points::adjust($p, 500, 'Test', 'seed', null);
    login($p->user, 'device-p');
    $this->withHeaders(['X-App-Mode' => 'pandit']);
    $in = kitCheckout(over: ['use_points' => 500]);
    $r = place($in)->assertCreated();
    expect($r->json('order.points_paise'))->toBe(50000)->and($p->wallet()->first()->available)->toEqual(0);
    $o = paid($r);
    expect($o->attribution)->toBeNull()->and((int) $o->discount_paise)->toBe(0);
    $this->postJson("/api/v1/orders/{$o->public_id}/cancel")->assertOk();
    expect($p->wallet()->first()->available)->toEqual(500)->and((int) $o->refresh()->refunded_paise)->toBe((int) $o->total_paise);
});

test('a wallet can go negative and future points clear it first', function () {
    $p = pandit();
    $o = delivered(referred($p));
    $issue = OrderFlow::reportIssue($o, ['type' => 'wrong']);
    // Released early by hand and spent before the refund lands.
    $n = $o->attribution->points;
    $o->update(['completed_at' => now()]);
    Points::release($o);
    Points::adjust($p, -$n, 'Spent', 'spend', null);
    OrderFlow::resolveIssue($issue, 'refunded', $o->subtotal_paise - $o->discount_paise, null);
    expect($p->wallet()->first()->available)->toEqual(-$n);
    Points::adjust($p, $n + 10, 'New points', 'new', null);
    expect($p->wallet()->first()->available)->toEqual(10);
});

test('points expire after 12 months, oldest first', function () {
    $p = pandit();
    Points::adjust($p, 100, 'Old', 'old', null);
    $this->travel(6)->months();
    Points::adjust($p, 50, 'New', 'new', null);
    Points::adjust($p, -30, 'Spent', 'spent', null);
    $this->travel(6)->months();
    $this->travel(1)->days();
    expect(Points::expire())->toBe(70)->and($p->wallet()->first()->available)->toEqual(50);
});

test('a festival bonus stops at its budget', function () {
    $p = pandit();
    $c = Campaign::create(['name' => 'Navratri 2×', 'multiplier' => 2, 'starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'budget_points' => 10]);
    $base = referred($p)->attribution->points;
    expect($c->refresh()->used_points)->toBe(10);
    expect(referred($p, '+919999955555', 'device-z')->attribution->points)->toBe($base - 10);
});

test('a new rate applies to new orders only', function () {
    $p = pandit();
    $o = referred($p);
    $points = $o->attribution->points;
    Rules::change(['points_gold_bp' => 1000], null, 'Test');
    expect($o->refresh()->attribution->points)->toBe($points)->and($o->rule_version_id)->not->toBe(Rules::version()->id);
});

test('a hand adjustment needs a second person', function () {
    $p = pandit();
    [$a, $b] = Admin::whereIn('email', ['pandit@vaidikkarma.test', 'finance@vaidikkarma.test'])->get();
    $adj = PointAdjustment::create(['pandit_id' => $p->id, 'points' => 100, 'reason' => 'Goodwill', 'requested_by' => $a->id]);
    expect(fn () => Pandits::approveAdjustment($adj, $a))->toThrow(Problem::class);
    Pandits::approveAdjustment($adj, $b);
    expect($p->wallet()->first()->available)->toEqual(100);
});

test('the ledger cannot be edited, even in the database', function () {
    $p = pandit();
    Points::adjust($p, 100, 'Test', 'x', null);
    expect(fn () => DB::transaction(fn () => PointLedger::query()->update(['points' => 999])))->toThrow(QueryException::class);
});
