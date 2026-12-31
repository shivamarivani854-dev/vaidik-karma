<?php

namespace Database\Seeders;

use App\Domain\Delivery\Slots;
use App\Domain\Orders\Checkout;
use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Pandits\Pandits;
use App\Domain\Payments\Payments;
use App\Models\Address;
use App\Models\Admin;
use App\Models\Cart;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\Puja;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Fake people and orders, placed through the real order code, so every screen has something to show. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $pandits = [];
        foreach ([
            ['+919839000001', 'Ramesh Shukla', 'Acharya', 'Aliganj', 22, ['Hindi', 'Sanskrit'], ['satyanarayan-katha', 'griha-pravesh', 'rudrabhishek', 'vivah'], ['Aliganj', 'Indira Nagar'], true, 'RAMESH108', 'Performs griha pravesh and vivah with full Vedic vidhi. Explains each step to the family.'],
            ['+919839000002', 'Vinod Mishra', 'Pandit', 'Gomti Nagar', 14, ['Hindi', 'Sanskrit', 'English'], ['satyanarayan-katha', 'ganesh-puja', 'mundan', 'namkaran'], ['Gomti Nagar', 'Hazratganj'], true, 'VINOD51', 'Known for katha that children also sit through.'],
            ['+919839000003', 'Girish Tripathi', 'Shastri', 'Alambagh', 31, ['Hindi', 'Sanskrit', 'Awadhi'], ['rudrabhishek', 'vastu-shanti', 'shradh', 'navratri-puja'], ['Alambagh', 'Hazratganj'], true, 'GIRISH21', 'Rudrabhishek, vastu shanti and pitru karma.'],
            ['+919839000004', 'Anil Pandey', 'Pandit', 'Indira Nagar', 6, ['Hindi'], ['satyanarayan-katha', 'sundarkand'], ['Indira Nagar'], false, 'ANIL11', null],
        ] as [$phone, $name, $title, $area, $years, $langs, $pujas, $zs, $ok, $code, $bio]) {
            $u = User::create(['phone' => $phone, 'name' => $name]);
            $p = Pandits::register($u, ['display_name' => $name, 'title' => $title, 'area' => $area, 'experience_years' => $years, 'languages' => $langs, 'bio' => $bio]);
            $p->update(['code' => $code, 'status' => 'under_review']);
            $p->pujas()->sync(Puja::whereIn('slug', $pujas)->pluck('id'));
            $p->zones()->sync(Zone::whereIn('name_en', $zs)->pluck('id'));
            if ($ok) {
                Pandits::verify($p, null);
            }
            $pandits[] = $p;
        }
        $pandits[0]->update(['tier' => 'gold']);
        $this->address($pandits[0]->user, 'Ghar', 'B-12', 'Sector K, Aliganj', 'Near Purana Hanuman Mandir', '226024');

        $people = [];
        foreach ([['+919999900001', 'Anita Srivastava', '3/214', 'Vipul Khand, Gomti Nagar', 'Behind Patrakarpuram market', '226010'], ['+919999900002', 'Sanjay Agarwal', 'Flat 402, Shalimar', 'Vibhuti Khand, Gomti Nagar', 'Opposite Wave Mall', '226010'], ['+919999900003', 'Rekha Tiwari', '18', 'Sector B, Aliganj', 'Near Kapoorthala crossing', '226024'], ['+919999900004', 'Manoj Bajpai', 'C-1190', 'Indira Nagar', 'Near Munshi Pulia', '226016']] as [$phone, $name, $house, $area, $lm, $pin]) {
            $u = User::create(['phone' => $phone, 'name' => $name]);
            $this->address($u, 'Home', $house, $area, $lm, $pin);
            $people[] = $u;
        }

        $steps = [S::Confirmed, S::Packing, S::Packed, S::OutForDelivery, S::Delivered, S::Completed];
        $rider = Admin::where('email', 'rider@vaidikkarma.test')->first();
        foreach ([
            [0, 'satyanarayan-katha', 0, 6, 'online'], [2, 'griha-pravesh', 0, 6, 'online'], [3, 'ganesh-puja', 0, 6, 'cod'], [1, 'lakshmi-puja', 1, 6, 'online'], [2, 'sundarkand', 2, 6, 'cod'], [1, 'mundan', 0, 6, 'online'],
            [0, 'ganesh-puja', 1, 5, 'online'], [3, 'satyanarayan-katha', 3, 4, 'cod'], [1, 'rudrabhishek', 2, 4, 'online'], [2, 'navratri-puja', 0, 3, 'online'], [0, 'namkaran', 1, 2, 'online'], [3, 'sundarkand', null, 1, 'cod'], [1, 'satyanarayan-katha', 0, 0, 'online'], [2, 'lakshmi-puja', null, 0, 'cod'],
        ] as $n => [$who, $puja, $by, $done, $pay]) {
            $u = $people[$who];
            $o = $this->order($u, $puja, $by === null ? null : $pandits[$by], $pay, $n);
            foreach (array_slice($steps, 0, $done) as $to) {
                if ($to === S::OutForDelivery) {
                    $o->delivery()->update(['rider_id' => $rider->id, 'status' => 'assigned']);
                }
                if ($to === S::Delivered && $o->isCod()) {
                    $o->delivery()->update(['cod_collected_paise' => $o->total_paise, 'collection_method' => 'cash']);
                }
                OrderFlow::move($o, $to);
            }
            if ($done >= 5) {
                // Spread finished orders over the last weeks. History rows stay as written.
                $ago = $done === 5 ? 0 : 4 + $n * 6;
                $o->update(['placed_at' => now()->subDays($ago + 1), 'delivered_at' => now()->subDays($ago)->subHours(2), 'completed_at' => $done === 6 ? now()->subDays(max(0, $ago - 2)) : null]);
                $o->forceFill(['created_at' => now()->subDays($ago + 1)])->save();
            }
        }

        $photo = 'lists/demo-list.jpg';
        Storage::disk('local')->put($photo, file_get_contents(database_path('seeders/demo-list.jpg')));
        foreach ([[0, 'griha-pravesh', 0], [3, 'satyanarayan-katha', null]] as [$who, $puja, $by]) {
            ListUpload::create(['user_id' => $people[$who]->id, 'files' => [$photo], 'file_hash' => hash('sha256', $who.$puja), 'puja_id' => Puja::where('slug', $puja)->value('id'), 'puja_at' => now(config('vkk.timezone'))->addDays(4)->setTime(11, 0), 'pandit_id' => $by === null ? null : $pandits[$by]->id, 'sla_due_at' => now()->addMinutes(25)]);
        }

        Lead::create(['type' => 'booking', 'user_id' => $people[1]->id, 'puja_id' => Puja::where('slug', 'griha-pravesh')->value('id'), 'pandit_id' => $pandits[0]->id, 'preferred_at' => now(config('vkk.timezone'))->addDays(9)->setTime(9, 0), 'area' => 'Gomti Nagar', 'details' => ['note' => 'New flat, about 25 guests.'], 'sla_due_at' => now()->addDay()]);
        Lead::create(['type' => 'kundali', 'user_id' => $people[2]->id, 'details' => ['name' => 'Aarav Tiwari', 'birth_date' => '2024-08-14', 'birth_time' => '06:42', 'birth_place' => 'Lucknow'], 'sla_due_at' => now()->addDay()]);
        $t = Ticket::create(['user_id' => $people[3]->id, 'number' => 'T-DEMO001', 'category' => 'order', 'subject' => 'Can my order come one slot earlier?']);
        $t->messages()->create(['author' => 'user', 'body' => 'Can my order come one slot earlier? Pandit ji is coming at 9.']);
    }

    private function address(User $u, string $label, string $house, string $area, string $landmark, string $pin): Address
    {
        return Address::create(['user_id' => $u->id, 'label' => $label, 'contact_name' => $u->name, 'contact_phone' => $u->phone, 'house' => $house, 'street_area' => $area, 'landmark' => $landmark, 'pincode' => $pin, 'zone_id' => Zone::whereJsonContains('pincodes', $pin)->value('id'), 'is_default' => true]);
    }

    private function order(User $u, string $slug, ?Pandit $by, string $pay, int $n): Order
    {
        $cart = Cart::firstOrCreate(['user_id' => $u->id, 'mode' => 'customer']);
        $puja = Puja::where('slug', $slug)->with('defaultKit.items')->first();
        $cart->update(['puja_id' => $puja->id, 'pandit_id' => $by?->id, 'pandit_source' => $by ? 'typed' : null, 'pandit_removed' => ! $by]);
        foreach ($puja->defaultKit->items->where('is_optional', false) as $i) {
            $cart->items()->create(['variant_id' => $i->variant_id, 'qty' => $i->default_qty]);
        }
        $address = $u->addresses()->first();
        for ($day = 1 + $n % 2; ; $day++) {
            $puja6pm = now(config('vkk.timezone'))->addDays($day)->setTime(18, 0);
            $date = $puja6pm->toDateString();
            // Only times that suit the puja, so this works at any hour of the day.
            $slot = collect(Slots::forDay($address->zone, $date, $puja6pm, true))->where('available', true)->values()->get($n % 3);
            if ($slot) {
                break;
            }
        }
        $in = ['address_id' => $address->public_id, 'slot_id' => $slot['id'], 'slot_date' => $date, 'puja_at' => $puja6pm->toIso8601String(), 'payment_method' => $pay];
        $c = new Checkout($u, $cart->refresh(), $in);
        if (! $c->codAllowed) {
            $in['payment_method'] = 'online';
            $c = new Checkout($u, $cart, $in);
        }
        $o = PlaceOrder::run($u, $cart, $in + ['expected_total_paise' => $c->price['total_paise']], "demo-{$n}");
        if ($o->status === S::PendingPayment) {
            Payments::captured($o->payments()->first()->provider_order_id, "test_pay_demo_{$n}", $o->total_paise, 'upi');
        }
        DB::table('app_notifications')->where('user_id', $u->id)->where('type', '!=', 'order_placed')->delete();

        return $o->refresh();
    }
}
