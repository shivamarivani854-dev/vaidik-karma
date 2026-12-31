<?php

use App\Domain\Delivery\ZoneLocator;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Quotes\Quotes;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function uploadList(array $extra = [], ?UploadedFile $file = null): array
{
    return test()->post('/api/v1/uploads', $extra + ['files' => [$file ?? UploadedFile::fake()->image('list.jpg', 600, 800)]], ['Accept' => 'application/json'])->json();
}

test('a photo becomes a quote and the quote becomes an order at the quoted price', function () {
    Storage::fake('local');
    $p = pandit();
    login(person());
    $up = uploadList(['puja' => 'griha-pravesh', 'puja_at' => '2027-01-12T17:00:00+05:30', 'pandit_code' => 'RAM108']);
    $ghee = ProductVariant::where('sku', 'GHEE-3')->first();
    Quotes::send(ListUpload::findPublic($up['id']), [
        ['raw_text' => 'देसी घी 1 किलो', 'variant_id' => $ghee->id, 'qty' => 1, 'unit_price_paise' => 80000],
        ['raw_text' => 'शमी की लकड़ी', 'qty' => 1, 'unit_price_paise' => 5000],
        ['raw_text' => 'पीली सरसों', 'availability' => 'unavailable'],
    ], null);
    $ghee->update(['price_paise' => 86000]);
    $q = $this->getJson("/api/v1/uploads/{$up['id']}")->assertJsonPath('status', 'quoted')->assertJsonPath('quote_total_paise', 85000)->json('quote');
    $in = ['quote_id' => $q['id'], 'address_id' => address(), 'slot_date' => '2027-01-12', 'slot_id' => slotAt('10:00'), 'puja_at' => '2027-01-12T17:00:00+05:30', 'payment_method' => 'online'];
    $o = Order::findPublic(place($in)->assertCreated()->json('order.id'));
    expect((int) $o->subtotal_paise)->toBe(85000)->and($o->items()->count())->toBe(2)->and($o->attribution->pandit_id)->toBe($p->id);
    place($in + ['expected_total_paise' => 0])->assertStatus(409)->assertJsonPath('code', 'QUOTE_EXPIRED'); // cannot be used twice
});

test('a quote expires after 24 hours or 3 hours before the puja', function () {
    Storage::fake('local');
    login(person());
    $up = ListUpload::findPublic(uploadList(['puja_at' => '2027-01-11T20:00:00+05:30'])['id']);
    $q = Quotes::send($up, [['variant_id' => variantId(), 'qty' => 1, 'unit_price_paise' => 100]], null);
    expect($q->valid_until->timezone('Asia/Kolkata')->format('d H:i'))->toBe('11 17:00');
    $this->travel(8)->hours();
    Quotes::expire();
    expect($up->refresh()->status)->toBe('expired');
});

test('the same photo sent twice is one request, and only its owner can see it', function () {
    Storage::fake('local');
    login(person());
    $f = UploadedFile::fake()->image('list.jpg', 600, 800);
    $a = uploadList(file: $f);
    expect(uploadList(file: $f)['id'])->toBe($a['id']);
    login(person('+919999933333'), 'device-b');
    $this->getJson("/api/v1/uploads/{$a['id']}")->assertNotFound();
});

test('two free services in 30 days', function () {
    login(person());
    foreach ([1, 2] as $_) {
        $this->postJson('/api/v1/leads', ['type' => 'kundali', 'details' => ['birth_date' => '1990-01-01']])->assertCreated();
    }
    $this->postJson('/api/v1/leads', ['type' => 'lagn'])->assertStatus(429)->assertJsonPath('code', 'FREE_LIMIT');
    expect(DB::table('leads')->value('details'))->not->toContain('1990'); // encrypted
});

test('a chosen Pandit can accept a booking once', function () {
    $p = pandit();
    login(person());
    $id = $this->postJson('/api/v1/leads', ['type' => 'booking', 'puja' => 'mundan', 'pandit_id' => $p->public_id, 'area' => 'Aliganj'])->assertCreated()->json('id');
    login($p->user, 'device-p');
    $this->postJson("/api/v1/pandit/bookings/{$id}/accept")->assertOk()->assertJsonPath('pandit_response', 'accepted');
    $this->postJson("/api/v1/pandit/bookings/{$id}/decline")->assertStatus(409);
});

test('search understands Hindi, English and Hinglish', function (string $q, string $name) {
    expect(collect($this->getJson('/api/v1/products?q='.urlencode($q))->json('items'))->pluck('name_en'))->toContain($name);
})->with([['moli', 'Kalawa (mauli)'], ['घी', 'Desi cow ghee'], ['rolee', 'Roli kumkum'], ['desi ghi', 'Desi cow ghee'], ['Marigold', 'Marigold flowers']]);

test('fresh items follow the cut-off times', function () {
    $day = fn (string $date) => collect($this->getJson('/api/v1/slots?zone_id='.zoneId()."&date={$date}&perishable=1")->json())->where('available', true)->count();
    // 10:00 on the 11th: today from noon with 3 hours' notice, so 14, 16 and 18.
    expect($day('2027-01-11'))->toBe(3)->and($day('2027-01-12'))->toBe(7);
    $this->travelTo('2027-01-11 16:00:00'); // 21:30
    expect($day('2027-01-12'))->toBe(4)->and($day('2027-01-13'))->toBe(7);
});

test('the map pin finds the zone', function () {
    expect(ZoneLocator::find(26.85, 81.00, null)?->name_en)->toBe('Gomti Nagar')->and(ZoneLocator::find(28.6, 77.2, null))->toBeNull();
});

test('the share page has a WhatsApp preview and leads to the app', function () {
    $p = pandit();
    $l = $p->lists()->create(['code' => 'KATHA2', 'title' => 'सत्यनारायण कथा']);
    $l->items()->create(['variant_id' => variantId(), 'qty' => 2]);
    $this->get('/l/KATHA2')->assertOk()->assertSee('og:title', false)->assertSee('सत्यनारायण कथा')->assertSee('/list/KATHA2')->assertSee('http-equiv', false);
    // From a phone on the same Wi-Fi it opens the app, not the phone's own localhost.
    $this->get('http://192.168.1.5:8000/l/KATHA2')->assertSee('vaidikkarma://list/KATHA2')->assertDontSee('http-equiv', false);
});

test('an account with an open order cannot be deleted yet', function () {
    login(person());
    $o = paid(place(kitCheckout()));
    $this->deleteJson('/api/v1/me')->assertStatus(409);
    walk($o, S::Confirmed, S::Packing, S::Packed, S::OutForDelivery, S::Delivered);
    $this->deleteJson('/api/v1/me')->assertOk();
});
