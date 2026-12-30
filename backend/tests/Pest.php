<?php

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Payments\Payments;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\ProductVariant;
use App\Models\Puja;
use App\Models\SlotTemplate;
use App\Models\User;
use App\Models\Zone;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\StaffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->beforeEach(function () {
    $this->travelTo('2027-01-11 04:30:00'); // Monday, 10:00 in Lucknow
    $this->seed([StaffSeeder::class, CatalogSeeder::class]);
})->in('Feature');

function person(string $phone = '+919999911111', string $name = 'Anita Devi'): User
{
    return User::firstOrCreate(['phone' => $phone], ['name' => $name]);
}

function pandit(string $phone = '+919839011111', string $status = 'verified', string $tier = 'gold', string $code = 'RAM108'): Pandit
{
    return Pandit::create(['user_id' => person($phone, 'Ram Shukla')->id, 'display_name' => 'Ram Shukla', 'title' => 'Acharya', 'area' => 'Aliganj', 'code' => $code, 'status' => $status, 'tier' => $tier]);
}

function login(User $u, string $device = 'device-a'): void
{
    test()->withHeaders(['X-Device-Id' => $device, 'X-App-Mode' => 'customer']);
    Sanctum::actingAs($u, ['app']);
}

function address(array $over = []): string
{
    return test()->postJson('/api/v1/addresses', $over + ['label' => 'Home', 'contact_name' => 'Anita Devi', 'contact_phone' => '9999911111', 'house' => '12', 'street_area' => 'Vipul Khand', 'landmark' => 'Near park', 'pincode' => '226010'])->assertCreated()->json('id');
}

/** Fills the cart from a puja kit and returns valid checkout input. */
function kitCheckout(string $slug = 'satyanarayan-katha', array $over = []): array
{
    $items = Puja::where('slug', $slug)->first()->defaultKit->items()->with('variant')->get()->map(fn ($i) => ['variant_id' => $i->variant->public_id, 'qty' => 1])->all();
    test()->postJson('/api/v1/cart/kits', ['puja' => $slug, 'items' => $items])->assertOk();

    return $over + ['address_id' => address(), 'slot_date' => '2027-01-12', 'slot_id' => slotAt('10:00'), 'puja_at' => '2027-01-12T17:00:00+05:30', 'payment_method' => 'online'];
}

function slotAt(string $start): int
{
    return SlotTemplate::where('starts_at', $start)->value('id');
}

function zoneId(string $name = 'Gomti Nagar'): int
{
    return Zone::where('name_en', $name)->value('id');
}

function variantId(string $sku = 'ROLI-1'): int
{
    return ProductVariant::where('sku', $sku)->value('id');
}

function place(array $in, ?string $key = null): TestResponse
{
    $in['expected_total_paise'] ??= test()->postJson('/api/v1/checkout/preview', $in)->assertOk()->json('total_paise');

    return test()->withHeaders(['Idempotency-Key' => $key ?? (string) Str::uuid()])->postJson('/api/v1/orders', $in);
}

function paid(TestResponse $r): Order
{
    $o = Order::findPublic($r->assertCreated()->json('order.id'));
    $p = $o->payments()->first();
    Payments::captured($p->provider_order_id, 'pay_'.Str::random(8), $p->amount_paise, 'upi');

    return $o->refresh();
}

function walk(Order $o, S ...$steps): Order
{
    foreach ($steps as $s) {
        OrderFlow::move($o, $s);
    }

    return $o->refresh();
}

function delivered(Order $o): Order
{
    return walk($o, S::Confirmed, S::Packing, S::Packed, S::OutForDelivery, S::Delivered);
}
