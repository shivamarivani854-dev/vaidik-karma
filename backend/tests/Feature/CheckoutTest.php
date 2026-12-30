<?php

use App\Domain\Identity\Otp;
use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Payments\Payments;
use App\Domain\Payments\TestGateway;
use App\Domain\Shared\Problem;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\SlotCapacity;
use App\Models\StockLevel;

test('a phone number logs in with the code and gets a token', function () {
    config(['vkk.test_otp' => '123456']);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '99999 22222'])->assertOk();
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => '9999922222', 'code' => '000000'])->assertStatus(422)->assertJsonPath('code', 'OTP_WRONG');
    $token = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '9999922222', 'code' => '123456'])->assertOk()->json('token');
    $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('phone', '+919999922222');
});

test('three wrong codes use up the OTP', function () {
    config(['vkk.test_otp' => '123456']);
    $this->postJson('/api/v1/auth/otp/request', ['phone' => '9999922222']);
    foreach (range(1, 3) as $_) {
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '9999922222', 'code' => '000000']);
    }
    $this->postJson('/api/v1/auth/otp/verify', ['phone' => '9999922222', 'code' => '123456'])->assertJsonPath('code', 'OTP_EXPIRED');
});

test('the test OTP never works in production', function () {
    config(['vkk.test_otp' => '123456']);
    app()->detectEnvironment(fn () => 'production');
    expect(Otp::testCode())->toBeNull();
});

test('an order is paid, placed once, and reserves stock and a slot', function () {
    login(person());
    $r = place(kitCheckout());
    $o = Order::findPublic($r->json('order.id'));
    expect($o->status)->toBe(S::PendingPayment);
    $roli = $o->items()->where('name_en', 'Roli kumkum')->first();
    expect(StockLevel::where('variant_id', $roli->variant_id)->value('reserved'))->toBe(1)->and(SlotCapacity::first()->booked)->toBe(1);

    $p = $o->payments()->first();
    Payments::captured($p->provider_order_id, 'pay_1', $p->amount_paise, 'upi');
    Payments::captured($p->provider_order_id, 'pay_1', $p->amount_paise, 'upi'); // webhook after the app
    expect($o->refresh()->status)->toBe(S::Placed)->and($o->history()->where('to', 'placed')->count())->toBe(1);
});

test('a double tap makes one order', function () {
    login(person());
    $in = kitCheckout();
    $a = place($in, 'same-key')->json('order.id');
    $b = place($in + ['expected_total_paise' => 1], 'same-key')->json('order.id');
    expect($a)->toBe($b)->and(Order::count())->toBe(1);
});

test('a changed price must be confirmed again', function () {
    login(person());
    $in = kitCheckout();
    $in['expected_total_paise'] = $this->postJson('/api/v1/checkout/preview', $in)->json('total_paise');
    $v = ProductVariant::where('sku', 'ROLI-1')->first();
    $v->update(['price_paise' => $v->price_paise + 300]);
    place($in)->assertStatus(409)->assertJsonPath('code', 'PRICE_CHANGED')->assertJsonPath('new_total_paise', $in['expected_total_paise'] + 300);
    expect(Order::count())->toBe(0);
});

test('stock cannot be oversold', function () {
    login(person());
    $in = kitCheckout();
    StockLevel::where('variant_id', ProductVariant::where('sku', 'ROLI-1')->value('id'))->update(['on_hand' => 0]);
    place($in)->assertStatus(409)->assertJsonPath('code', 'OUT_OF_STOCK');
});

test('a full slot is refused', function () {
    login(person());
    $in = kitCheckout();
    SlotCapacity::create(['zone_id' => zoneId(), 'slot_template_id' => slotAt('10:00'), 'date' => '2027-01-12', 'capacity' => 1, 'booked' => 1]);
    place($in)->assertStatus(409)->assertJsonPath('code', 'SLOT_FULL');
    expect(StockLevel::sum('reserved'))->toEqual(0);
});

test('samagri never arrives less than two hours before the puja', function () {
    login(person());
    place(kitCheckout(over: ['puja_at' => '2027-01-12T13:59:00+05:30']))->assertJsonPath('code', 'SLOT_NOT_VALID'); // this slot ends at 12:00
});

test('an address outside the zones cannot order', function () {
    login(person());
    place(kitCheckout(over: ['address_id' => address(['pincode' => '110001'])]))->assertJsonPath('code', 'NOT_SERVICEABLE');
});

test('cash on delivery has a limit and stops after two refusals', function () {
    $u = person();
    login($u);
    $in = kitCheckout(over: ['payment_method' => 'cod']);
    $this->postJson('/api/v1/checkout/preview', $in)->assertJsonPath('cod_allowed', true)->assertJsonPath('cod_fee_paise', 2000);
    $u->update(['cod_refusals' => 2]);
    place($in)->assertJsonPath('code', 'COD_NOT_ALLOWED');
    $u->update(['cod_refusals' => 0]);
    $this->putJson('/api/v1/cart/items', ['items' => [['variant_id' => ProductVariant::where('sku', 'GHEE-3')->value('public_id'), 'qty' => 3]]]);
    $this->postJson('/api/v1/checkout/preview', $in)->assertJsonPath('cod_allowed', false)->assertJsonPath('cod_reason', 'over_limit');
});

test('cancelling before packing gives back money, stock and the slot', function () {
    login(person());
    $o = paid(place(kitCheckout()));
    $this->postJson("/api/v1/orders/{$o->public_id}/cancel")->assertOk()->assertJsonPath('status', 'refunded');
    expect($o->refresh()->refunded_paise)->toEqual($o->total_paise)->and(StockLevel::sum('reserved'))->toEqual(0)->and(SlotCapacity::first()->booked)->toBe(0);
});

test('a customer cannot cancel once packing starts', function () {
    login(person());
    $o = walk(paid(place(kitCheckout())), S::Confirmed, S::Packing);
    $this->postJson("/api/v1/orders/{$o->public_id}/cancel")->assertStatus(409)->assertJsonPath('code', 'CANNOT_CANCEL');
});

test('unpaid orders are cancelled after 30 minutes, and late money is sent back', function () {
    login(person());
    $o = Order::findPublic(place(kitCheckout())->json('order.id'));
    $this->travel(31)->minutes();
    OrderFlow::cancelUnpaid();
    expect($o->refresh()->status)->toBe(S::Cancelled)->and(StockLevel::sum('reserved'))->toEqual(0);
    $p = $o->payments()->first();
    Payments::captured($p->provider_order_id, 'pay_late', $p->amount_paise, 'upi');
    expect($o->refresh()->status)->toBe(S::Refunded)->and((int) $o->refunded_paise)->toBe((int) $o->total_paise);
});

test('a second payment for the same order is returned', function () {
    login(person());
    $o = paid(place(kitCheckout()));
    Payments::captured($o->payments()->first()->provider_order_id, 'pay_second', $o->total_paise, 'upi');
    expect($o->refunds()->where('reason', 'Paid twice')->value('status'))->toBe('processed')->and($o->refresh()->status)->toBe(S::Placed)->and((int) $o->refunded_paise)->toBe(0);
});

test('webhooks need a valid signature and run once', function () {
    login(person());
    $o = Order::findPublic(place(kitCheckout())->json('order.id'));
    $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_hook', 'order_id' => $o->payments()->value('provider_order_id'), 'amount' => $o->total_paise, 'currency' => 'INR', 'method' => 'upi']]]]);
    $send = fn ($sig) => $this->call('POST', '/api/v1/webhooks/razorpay', [], [], [], ['HTTP_X-Razorpay-Signature' => $sig, 'HTTP_X-Razorpay-Event-Id' => 'evt_1', 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], $body);
    $send('wrong')->assertStatus(400);
    expect($o->refresh()->status)->toBe(S::PendingPayment);
    $sig = (new TestGateway)->webhookSignature($body);
    $send($sig)->assertOk();
    $send($sig)->assertOk();
    expect($o->refresh()->status)->toBe(S::Placed)->and($o->payments()->count())->toBe(1);
});

test('a wrong amount is refused', function () {
    login(person());
    $o = Order::findPublic(place(kitCheckout())->json('order.id'));
    Payments::captured($o->payments()->value('provider_order_id'), 'pay_x', 100, 'upi');
})->throws(Problem::class);

test('one person can never open another person’s order, address or upload', function () {
    login(person());
    $o = paid(place(kitCheckout()));
    $addr = $this->getJson('/api/v1/addresses')->json('0.id');
    login(person('+919999933333', 'Someone Else'), 'device-b');
    $this->getJson("/api/v1/orders/{$o->public_id}")->assertNotFound();
    $this->postJson("/api/v1/orders/{$o->public_id}/cancel")->assertNotFound();
    $this->patchJson("/api/v1/addresses/{$addr}", ['label' => 'x', 'contact_name' => 'x', 'contact_phone' => '9999911111', 'house' => 'x', 'street_area' => 'x', 'landmark' => 'x', 'pincode' => '226010'])->assertNotFound();
    $this->getJson('/api/v1/pandit/wallet')->assertForbidden();
});

test('an item that runs out at packing is refunded, and a cash bill goes down', function () {
    login(person());
    $o = paid(place(kitCheckout()));
    $i = $o->items()->where('name_en', 'Panchmewa')->first();
    OrderFlow::removeItem($i, 'Out of stock', null);
    expect((int) $o->refresh()->refunded_paise)->toBe((int) $i->line_total_paise);

    $c = Order::findPublic(place(kitCheckout(over: ['payment_method' => 'cod']))->json('order.id'));
    $was = $c->total_paise;
    $j = $c->items()->first();
    OrderFlow::removeItem($j, 'Out of stock', null);
    expect((int) $c->refresh()->total_paise)->toBe((int) ($was - $j->line_total_paise));
});

test('invoice numbers have no gaps', function () {
    login(person());
    foreach ([1, 2, 3] as $_) {
        walk(paid(place(kitCheckout())), S::Confirmed, S::Packing, S::Packed);
    }
    expect(Invoice::orderBy('id')->pluck('number')->all())->toBe(['VK/26-27/000001', 'VK/26-27/000002', 'VK/26-27/000003']);
});

test('impossible status changes are refused', function () {
    login(person());
    OrderFlow::move(paid(place(kitCheckout())), S::Delivered);
})->throws(Problem::class);

test('a problem can be reported within 24 hours only', function () {
    login(person());
    $o = delivered(paid(place(kitCheckout())));
    $this->travel(25)->hours();
    $this->postJson("/api/v1/orders/{$o->public_id}/issues", ['type' => 'damaged'])->assertStatus(409)->assertJsonPath('code', 'ISSUE_WINDOW_CLOSED');
});

test('a request without a login gets a clear answer, even from a plain browser', function () {
    $this->get('/api/v1/me')->assertUnauthorized();
});
