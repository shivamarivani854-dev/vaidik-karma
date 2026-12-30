<?php

use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Rules;
use App\Filament\Admin\Pages\BusinessRules;
use App\Filament\Admin\Pages\Packing;
use App\Filament\Admin\Resources\OrderResource;
use App\Filament\Admin\Resources\Pages\ListOrders;
use App\Filament\Admin\Resources\Pages\ListPandits;
use App\Filament\Admin\Resources\Pages\ManageKit;
use App\Filament\Admin\Resources\Pages\ManageLead;
use App\Filament\Admin\Resources\Pages\ManagePointAdjustment;
use App\Filament\Admin\Resources\Pages\ManageProduct;
use App\Filament\Admin\Resources\Pages\ManageRefund;
use App\Filament\Admin\Resources\Pages\ManageSettlement;
use App\Filament\Admin\Resources\Pages\ManageStock;
use App\Filament\Admin\Resources\Pages\ManageTicket;
use App\Filament\Admin\Resources\Pages\ViewOrder;
use App\Filament\Admin\Resources\Pages\WorkQuote;
use App\Filament\Admin\Resources\Relations\OrderItems;
use App\Filament\Admin\Resources\SettlementResource;
use App\Filament\Admin\Widgets\TodayStats;
use App\Filament\Admin\Widgets\ToDo;
use App\Filament\Rider\Pages\Deliveries;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\CodSettlement;
use App\Models\KitTemplate;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointAdjustment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Ticket;
use Database\Seeders\DemoSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Storage::fake('local');
    $this->seed(DemoSeeder::class);
});

function staff(string $role): Admin
{
    $a = Admin::role($role, 'admin')->first();
    test()->actingAs($a, 'admin');
    Filament::setCurrentPanel(Filament::getPanel($role === 'rider' ? 'rider' : 'admin'));
    Filament::bootCurrentPanel();

    return $a;
}

const PAGES = ['', 'orders', 'packing', 'quotes', 'dispatch', 'stocks', 'buying-list', 'pandits', 'point-adjustments', 'point-ledgers', 'campaigns', 'leads', 'tickets', 'customers', 'products', 'categories', 'pujas', 'kits', 'zones', 'slots', 'slot-days', 'banners', 'festivals', 'refunds', 'settlements', 'reports', 'business-rules', 'staff-members', 'audits', 'profile'];

test('the owner can open every page', function (string $page) {
    staff('super_admin');
    $this->get("/admin/{$page}")->assertOk();
})->with(PAGES);

test('each role sees only its own work', function (string $role, array $yes, array $no) {
    staff($role);
    foreach ($yes as $p) {
        $this->get("/admin/{$p}")->assertOk();
    }
    foreach ($no as $p) {
        $this->get("/admin/{$p}")->assertForbidden();
    }
})->with([
    ['catalog_manager', ['products', 'stocks'], ['orders', 'refunds', 'point-ledgers', 'business-rules', 'staff-members']],
    ['quote_executive', ['quotes', 'products'], ['orders', 'refunds', 'pandits', 'customers']],
    ['packer', ['orders', 'stocks'], ['products', 'refunds', 'quotes', 'customers']],
    ['support_agent', ['tickets', 'leads', 'orders'], ['refunds', 'pandits', 'stocks', 'reports']],
    ['finance', ['refunds', 'reports', 'point-ledgers', 'audits'], ['products', 'quotes', 'business-rules', 'staff-members']],
    ['pandit_relations', ['pandits', 'point-adjustments'], ['orders', 'refunds', 'business-rules']],
]);

test('riders cannot enter admin, and office staff cannot enter the rider panel', function () {
    staff('rider');
    $this->get('/admin/orders')->assertForbidden();
    $this->get('/rider')->assertOk();
    staff('ops_manager');
    $this->get('/rider')->assertForbidden();
});

test('an order is confirmed, packed and invoiced from the order page', function () {
    staff('ops_manager');
    $o = Order::where('status', S::Placed)->first();
    livewire(ViewOrder::class, ['record' => $o->id])->assertOk()->callAction('step')->callAction('step')->callAction('step')->assertHasNoErrors();
    expect($o->refresh()->status)->toBe(S::Packed)->and($o->packer->hasRole('ops_manager'))->toBeTrue()->and($o->invoices()->count())->toBe(1);
    livewire(ListOrders::class)->assertOk()->set('activeTab', 'ready')->assertCanSeeTableRecords([$o]);
});

test('a packer can replace or remove an item, and cannot cancel or refund', function () {
    staff('packer');
    $o = Order::where('status', S::Packing)->first();
    $items = $o->items()->orderBy('id')->get();
    $chandan = $o->items()->where('name_en', 'Chandan powder')->first();
    $args = ['ownerRecord' => $o, 'pageClass' => ViewOrder::class];
    livewire(OrderItems::class, $args)->assertOk()
        ->callTableAction('remove', $items[0], ['reason' => 'Out of stock'])
        ->callTableAction('swap', $chandan, ['variant_id' => variantId('ABIR-1')])->assertHasNoErrors();
    expect($items[0]->refresh()->status)->toBe('removed')->and($chandan->refresh()->status)->toBe('substituted');
    livewire(ViewOrder::class, ['record' => $o->id])->assertActionHidden('cancel')->assertActionHidden('refund');
});

test('a list is priced and sent from the quote desk', function () {
    staff('quote_executive');
    $u = ListUpload::where('status', 'submitted')->first();
    $v = ProductVariant::where('sku', 'GHEE-2')->first();
    livewire(WorkQuote::class, ['record' => $u->id])->assertOk()
        ->fillForm(['items' => [['raw_text' => 'देसी घी', 'variant_id' => $v->id, 'qty' => 2, 'unit_price_paise' => 415, 'availability' => 'available'], ['raw_text' => 'पीली सरसों', 'variant_id' => null, 'qty' => 1, 'unit_price_paise' => null, 'availability' => 'unavailable']], 'note' => 'Sarson is not available today'])
        ->call('send')->assertHasNoFormErrors();
    $q = $u->refresh()->liveQuote();
    expect($u->status)->toBe('quoted')->and($q->items)->toHaveCount(2)->and((int) $q->items[0]->unit_price_paise)->toBe(41500);
});

test('verifying a Pandit releases held points', function () {
    staff('pandit_relations');
    $p = Pandit::where('status', 'under_review')->first();
    $held = $p->wallet->held;
    expect($held)->toBeGreaterThan(0);
    livewire(ListPandits::class)->callTableAction('verify', $p);
    expect($p->refresh()->status)->toBe('verified')->and($p->wallet->refresh()->held)->toEqual(0)->and($p->wallet->pending)->toEqual($held);
});

test('a points adjustment is asked for by one person and approved by another', function () {
    $p = Pandit::first();
    $before = $p->wallet->available;
    staff('pandit_relations');
    livewire(ManagePointAdjustment::class)->callAction('create', ['pandit_id' => $p->id, 'points' => 50, 'reason' => 'Festival gift'])->assertHasNoErrors();
    $a = PointAdjustment::first();
    livewire(ManagePointAdjustment::class)->assertTableActionHidden('approve', $a);
    staff('finance');
    livewire(ManagePointAdjustment::class)->callTableAction('approve', $a);
    expect($p->wallet->refresh()->available)->toEqual($before + 50);
});

test('a large refund by ops waits for Finance', function () {
    $o = Order::where('total_paise', '>', 200000)->where('payment_method', 'online')->whereHas('payments', fn ($q) => $q->where('status', 'captured'))->first();
    staff('ops_manager');
    livewire(ViewOrder::class, ['record' => $o->id])->callAction('refund', ['amount' => 2100, 'reason' => 'Puja cancelled'])->assertHasNoErrors();
    $r = Refund::latest('id')->first();
    expect($r->status)->toBe('needs_approval')->and((int) $o->refresh()->refunded_paise)->toBe(0);
    staff('finance');
    livewire(ManageRefund::class)->callTableAction('approve', $r);
    expect((int) $o->refresh()->refunded_paise)->toBe(210000);
});

test('products are created with prices in rupees, and never above MRP', function () {
    staff('catalog_manager');
    $data = ['name_en' => 'Shami leaves', 'name_hi' => 'शमी पत्र', 'category_id' => Category::first()->id, 'gst_rate_bp' => 5, 'country_of_origin' => 'India', 'variants' => [['sku' => 'SHAMI-1', 'label_en' => '21 leaves', 'label_hi' => '21 पत्ते', 'mrp_paise' => 30, 'price_paise' => 35.5, 'max_per_order' => 10, 'is_active' => true]]];
    livewire(ManageProduct::class)->callAction('create', $data)->assertHasActionErrors(['variants.0.price_paise']);
    $data['variants'][0]['price_paise'] = 25.5;
    livewire(ManageProduct::class)->callAction('create', $data)->assertHasNoActionErrors();
    $v = ProductVariant::where('sku', 'SHAMI-1')->first();
    expect($v->price_paise)->toBe(2550)->and($v->product->gst_rate_bp)->toBe(500)->and($v->stock)->not->toBeNull();
    livewire(ManageProduct::class)->mountTableAction('edit', Product::first())->assertOk();
    livewire(ManageKit::class)->mountTableAction('edit', KitTemplate::first())->assertOk();
});

test('stock, requests and tickets can be updated', function () {
    staff('ops_manager');
    $s = StockLevel::where('availability_mode', 'stocked')->first();
    livewire(ManageStock::class)->callTableAction('adjust', $s, ['type' => 'wastage', 'qty' => 3, 'note' => 'Broken']);
    expect($s->refresh()->on_hand)->toBe(StockLevel::whereKey($s->id)->value('on_hand'))->and(StockMovement::where('type', 'wastage')->value('qty'))->toBe(-3);
    $l = Lead::where('type', 'kundali')->first();
    livewire(ManageLead::class)->callTableAction('open', $l, ['status' => 'contacted', 'outcome' => 'Called, chart shared']);
    expect($l->refresh()->status)->toBe('contacted');
    $t = Ticket::first();
    livewire(ManageTicket::class)->callTableAction('open', $t, ['reply' => 'Yes, moved to 8 am.', 'status' => 'resolved']);
    expect($t->refresh()->messages)->toHaveCount(2)->and($t->acknowledged_at)->not->toBeNull();
});

test('changing a rule needs a reason and makes a new version', function () {
    staff('super_admin');
    $page = livewire(BusinessRules::class)->assertOk()->fillForm(['discount_rate_bp' => 12]);
    $page->call('save')->assertHasFormErrors(['reason']);
    $page->fillForm(['reason' => 'Sawan offer'])->call('save')->assertHasNoFormErrors();
    expect(Rules::get('discount_rate_bp'))->toBe(1200)->and(Rules::get('cod_limit_paise'))->toBe(200000)->and(AuditLog::latest('id')->value('reason'))->toBe('Sawan offer');
});

test('a rider delivers with the code, collects cash and hands it over', function () {
    $r = staff('rider');
    $o = Order::where('status', S::OutForDelivery)->where('payment_method', 'cod')->first();
    $d = $o->delivery;
    $wrong = $d->otp_encrypted === '0000' ? '1111' : '0000';
    livewire(Deliveries::class)->assertOk()->callAction('deliver', ['otp' => $wrong, 'method' => 'cash'], ['id' => $d->id]);
    expect($o->refresh()->status)->toBe(S::OutForDelivery)->and($d->refresh()->otp_attempts)->toBe(1);
    livewire(Deliveries::class)->callAction('deliver', ['otp' => $d->otp_encrypted, 'method' => 'cash'], ['id' => $d->id])->assertHasNoErrors();
    expect($o->refresh()->status)->toBe(S::Delivered)->and((int) $d->refresh()->cod_collected_paise)->toBe((int) $o->total_paise);

    $due = SettlementResource::due($r->id)->sum('cod_collected_paise');
    staff('delivery_manager');
    livewire(ManageSettlement::class)->callAction('create', ['rider_id' => $r->id, 'received_paise' => $due / 100 - 10, 'note' => '₹10 short'])->assertHasNoErrors();
    expect((int) CodSettlement::first()->variance_paise)->toBe(-1000)->and(SettlementResource::due($r->id)->count())->toBe(0);
});

test('a rider cannot touch another rider’s delivery', function () {
    $o = Order::where('status', S::OutForDelivery)->first();
    $other = Admin::where('email', 'rider2@vaidikkarma.test')->first();
    $this->actingAs($other, 'admin');
    Filament::setCurrentPanel(Filament::getPanel('rider'));
    livewire(Deliveries::class)->callAction('fail', ['reason' => 'Wrong address'], ['id' => $o->delivery->id]);
    expect($o->refresh()->status)->toBe(S::OutForDelivery)->and($o->delivery->failure_reason)->toBeNull();
});

test('support can cancel while packing, but the packer role cannot', function () {
    $o = Order::where('status', S::Packing)->first();
    staff('support_agent');
    expect(OrderResource::may(true))->toBeFalse();
    livewire(ViewOrder::class, ['record' => $o->id])->callAction('cancel', ['reason' => 'Family emergency', 'refund' => 500])->assertHasNoErrors();
    expect($o->refresh()->status)->toBe(S::Refunded)->and((int) $o->refunds()->latest('id')->value('amount_paise'))->toBe(50000);
});

test('a packer ticks every item and only then finishes the order', function () {
    $me = staff('packer');
    $o = Order::where('status', S::Confirmed)->first();
    $page = livewire(Packing::class)->assertOk()->assertSee($o->public_no)->call('open', $o->id);
    expect($o->refresh()->status)->toBe(S::Packing)->and($o->packer_id)->toBe($me->id);
    $page->call('finish');
    expect($o->refresh()->status)->toBe(S::Packing);
    $items = $o->items()->orderBy('id')->get();
    $page->callAction('missing', ['what' => 'remove'], ['id' => $items[0]->id])->assertHasNoErrors();
    expect($items[0]->refresh()->status)->toBe('removed');
    foreach ($items->slice(1) as $i) {
        $page->call('tick', $i->id);
    }
    $page->call('finish');
    expect($o->refresh()->status)->toBe(S::Packed)->and($o->invoices()->count())->toBe(1);
});

test('packing cannot touch an item of another order', function () {
    staff('packer');
    $a = Order::where('status', S::Packing)->first();
    $other = Order::where('status', S::Delivered)->first()->items()->first();
    try {
        livewire(Packing::class)->call('open', $a->id)->call('tick', $other->id);
    } catch (ModelNotFoundException) {
    }
    expect($other->refresh()->packed)->toBeFalse();
});

test('a typed list and the puja kit fill the quote', function () {
    staff('quote_executive');
    $u = ListUpload::where('status', 'submitted')->first();
    $c = livewire(WorkQuote::class, ['record' => $u->id])->fillForm(['typed' => "देसी घी आधा किलो\nsupari 11\nपीली सरसों"]);
    $c->callAction(TestAction::make('read')->schemaComponent('typed'));
    $items = array_values($c->get('data.items'));
    expect($items)->toHaveCount(3)->and($items[0]['variant_id'])->toBe(variantId('GHEE-2'))->and((float) $items[0]['unit_price_paise'])->toBe(415.0)->and($items[2]['variant_id'])->toBeNull();
    $c->callAction(TestAction::make('kit')->schemaComponent('typed'));
    expect(count($c->get('data.items')))->toBeGreaterThan(20);
});

test('orders are found by customer name and phone', function () {
    staff('support_agent');
    // Delivered, so not in the tab that opens first: a search still finds it.
    $o = Order::where('status', S::Delivered)->with('user')->first();
    livewire(ListOrders::class)->searchTable(substr($o->user->phone, -10))->assertCanSeeTableRecords([$o]);
    livewire(ListOrders::class)->searchTable(strtolower($o->user->name))->assertCanSeeTableRecords([$o]);
    livewire(ListOrders::class)->searchTable('nobody by this name')->assertCanNotSeeTableRecords([$o]);
});

test('each role gets its own to-do list and no sales figures it should not see', function () {
    staff('packer');
    $this->get('/admin')->assertOk();
    livewire(ToDo::class)->assertSee('Orders to pack')->assertDontSee('Refunds to approve')->assertDontSee('Lists to price');
    expect(TodayStats::canView())->toBeFalse();
});
