<?php

namespace App\Http\Controllers\Api;

use App\Domain\Orders\Checkout;
use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\PlaceOrder;
use App\Domain\Payments\Payments;
use App\Domain\Payments\TestGateway;
use App\Domain\Referral\Attribution;
use App\Domain\Shared\Problem;
use App\Http\Present;
use App\Http\Uploads;
use App\Models\Cart;
use App\Models\Order;
use App\Models\PanditList;
use App\Models\ProductVariant;
use App\Models\Puja;
use App\Models\WebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class OrderController extends ApiController
{
    public function showCart(Request $r): JsonResponse
    {
        return response()->json(Present::cart($this->cart($r)));
    }

    /** Set exact quantities. Zero removes the line. */
    public function setItems(Request $r): JsonResponse
    {
        $d = $r->validate(['items' => 'required|array|max:80', 'items.*.variant_id' => 'required|string', 'items.*.qty' => 'required|integer|min:0|max:99']);
        $cart = $this->cart($r);
        $this->put($cart, $d['items'], add: false);

        return $this->showCart($r);
    }

    private function put(Cart $cart, array $items, bool $add): void
    {
        $variants = ProductVariant::whereIn('public_id', array_column($items, 'variant_id'))->get()->keyBy('public_id');
        foreach ($items as $i) {
            $v = $variants[$i['variant_id']] ?? null;
            if (! $v) {
                continue;
            }
            $line = $cart->items()->where('variant_id', $v->id)->first();
            $qty = min($v->max_per_order, $i['qty'] + ($add ? ($line->qty ?? 0) : 0));
            $qty > 0 ? $cart->items()->updateOrCreate(['variant_id' => $v->id], ['qty' => $qty, 'seen_price_paise' => $v->price_paise]) : $line?->delete();
        }
    }

    public function addKit(Request $r): JsonResponse
    {
        $d = $r->validate(['puja' => 'required|string', 'items' => 'required|array|min:1|max:80', 'items.*.variant_id' => 'required|string', 'items.*.qty' => 'required|integer|min:0|max:99']);
        $cart = $this->cart($r);
        $cart->update(['puja_id' => Puja::where('slug', $d['puja'])->value('id')]);
        $this->put($cart, $d['items'], add: true);

        return $this->showCart($r);
    }

    /** Opening a Pandit's list replaces the cart, so the yajman orders exactly what was recommended. */
    public function fromList(Request $r): JsonResponse
    {
        $d = $r->validate(['code' => 'required|string', 'items' => 'sometimes|array|max:80', 'items.*.variant_id' => 'required|string', 'items.*.qty' => 'required|integer|min:0|max:99']);
        $list = PanditList::where('code', strtoupper($d['code']))->with('items.variant', 'pandit')->first() ?? $this->missing();
        if (! $list->isOpen()) {
            throw new Problem('LIST_CLOSED', 'This list is no longer active. Ask your Pandit for a new link.', 'यह सूची अब चालू नहीं है। पंडित जी से नया लिंक मांगें।', 409);
        }
        $cart = $this->cart($r);
        $cart->items()->delete();
        $own = $list->pandit->user_id === $cart->user_id;
        $cart->update(['puja_id' => $list->puja_id, 'source_list_id' => $list->id, 'pandit_id' => $own ? null : $list->pandit_id, 'pandit_source' => $own ? null : 'list', 'pandit_removed' => false]);
        $this->put($cart, $d['items'] ?? $list->items->map(fn ($i) => ['variant_id' => $i->variant->public_id, 'qty' => $i->qty])->all(), add: false);

        return $this->showCart($r);
    }

    public function setPandit(Request $r): JsonResponse
    {
        $d = $r->validate(['code' => 'required|string|max:20']);
        $p = Attribution::check($d['code'], $this->user($r), $this->device($r));
        $this->cart($r)->update(['pandit_id' => $p->id, 'pandit_source' => 'typed', 'pandit_removed' => false]);

        return $this->showCart($r);
    }

    public function removePandit(Request $r): JsonResponse
    {
        $this->cart($r)->update(['pandit_id' => null, 'pandit_source' => null, 'pandit_removed' => true]);

        return $this->showCart($r);
    }

    private function checkoutInput(Request $r): array
    {
        return $r->validate([
            'address_id' => 'nullable|string', 'puja_at' => 'nullable|date', 'slot_id' => 'nullable|integer', 'slot_date' => 'nullable|date_format:Y-m-d',
            'payment_method' => 'nullable|in:online,cod', 'use_points' => 'nullable|integer|min:0', 'quote_id' => 'nullable|string',
            'quote_items' => 'nullable|array', 'quote_items.*.id' => 'required|integer', 'quote_items.*.qty' => 'required|integer|min:0|max:99',
        ]);
    }

    public function preview(Request $r): JsonResponse
    {
        return response()->json((new Checkout($this->user($r), $this->cart($r), $this->checkoutInput($r)))->toArray());
    }

    public function place(Request $r): JsonResponse
    {
        $total = $r->validate(['expected_total_paise' => 'required|integer|min:0', 'payment_method' => 'required|in:online,cod']);
        $order = PlaceOrder::run($this->user($r), $this->cart($r), [...$this->checkoutInput($r), ...$total], $this->key($r));

        return response()->json(['order' => Present::order($order), 'payment' => $this->paymentFor($order)], 201);
    }

    private function paymentFor(Order $o): ?array
    {
        $p = $o->status->value === 'pending_payment' ? $o->payments()->where('status', 'created')->latest('id')->first() : null;

        return $p ? [...Payments::gateway()->clientConfig(), 'provider_order_id' => $p->provider_order_id, 'amount_paise' => (int) $p->amount_paise] : null;
    }

    private function find(Request $r, string $id): Order
    {
        return $this->user($r)->orders()->where('public_id', $id)->first() ?? $this->missing();
    }

    public function index(Request $r): JsonResponse
    {
        $page = $this->user($r)->orders()->with('items', 'puja')->where('mode', $this->mode($r))->latest('id')->cursorPaginate(20);

        return response()->json(['items' => collect($page->items())->map(fn ($o) => Present::orderCard($o)), 'next_cursor' => $page->nextCursor()?->encode()]);
    }

    public function show(Request $r, string $id): JsonResponse
    {
        $o = $this->find($r, $id);

        return response()->json([...Present::order($o), 'payment' => $this->paymentFor($o)]);
    }

    public function cancel(Request $r, string $id): JsonResponse
    {
        $o = $this->find($r, $id);
        OrderFlow::cancel($o, 'customer', $this->user($r)->id, $r->input('reason') ?: 'Cancelled by customer');

        return response()->json(Present::order($o->fresh()));
    }

    public function issue(Request $r, string $id): JsonResponse
    {
        $o = $this->find($r, $id);
        $d = $r->validate(['type' => 'required|in:damaged,missing,wrong,late', 'note' => 'nullable|string|max:500', 'item_ids' => 'nullable|array', 'photos' => 'nullable|array|max:3', 'photos.*' => 'file|max:10240|mimes:jpg,jpeg,png,webp']);
        $d['photos'] = array_map(fn ($f) => Uploads::store($f, 'issues'), $r->file('photos', []));
        OrderFlow::reportIssue($o, $d);

        return response()->json(Present::order($o->fresh()), 201);
    }

    public function invoice(Request $r, string $id): JsonResponse
    {
        $inv = $this->find($r, $id)->invoices()->where('type', 'invoice')->first() ?? $this->missing();

        return response()->json(['number' => $inv->number, 'url' => URL::temporarySignedRoute('invoice', now()->addMinutes(10), ['invoice' => $inv->id])]);
    }

    public function reorder(Request $r, string $id): JsonResponse
    {
        $o = $this->find($r, $id);
        $cart = $this->cart($r);
        $cart->update(['puja_id' => $o->puja_id]);
        $this->put($cart, $o->items()->with('variant')->where('status', '!=', 'removed')->get()->filter(fn ($i) => $i->variant)->map(fn ($i) => ['variant_id' => $i->variant->public_id, 'qty' => $i->qty])->all(), add: false);

        return $this->showCart($r);
    }

    public function verifyPayment(Request $r): JsonResponse
    {
        $d = $r->validate(['provider_order_id' => 'required|string', 'payment_id' => 'required|string', 'signature' => 'required|string']);
        $o = $this->user($r)->orders()->whereHas('payments', fn ($q) => $q->where('provider_order_id', $d['provider_order_id']))->first() ?? $this->missing();
        if (! Payments::gateway()->signatureIsValid($d['provider_order_id'], $d['payment_id'], $d['signature'])) {
            throw new Problem('PAYMENT_NOT_VERIFIED', 'We could not confirm this payment. If money was taken, it will be matched shortly.', 'भुगतान की पुष्टि नहीं हो पाई। पैसा कटा है तो थोड़ी देर में मिल जाएगा।');
        }
        Payments::captured($d['provider_order_id'], $d['payment_id'], (int) $o->total_paise, null, ['via' => 'app']);

        return response()->json(Present::order($o->fresh()));
    }

    /** Test gateway only: plays the part of the bank page. */
    public function testPay(Request $r): JsonResponse
    {
        $g = Payments::gateway();
        abort_unless($g instanceof TestGateway, 404);
        $o = $this->find($r, (string) $r->input('order_id'));
        $p = $o->payments()->where('status', 'created')->latest('id')->first() ?? $this->missing();
        $id = 'test_pay_'.Str::random(14);

        return response()->json(['provider_order_id' => $p->provider_order_id, 'payment_id' => $id, 'signature' => $g->sign($p->provider_order_id, $id)]);
    }

    public function webhook(Request $r): JsonResponse
    {
        if (! Payments::gateway()->webhookIsValid($r->getContent(), (string) $r->header('X-Razorpay-Signature'))) {
            abort(400, 'Bad signature');
        }
        $type = (string) $r->input('event');
        $event = WebhookEvent::firstOrCreate(['provider' => 'razorpay', 'event_id' => $r->header('X-Razorpay-Event-Id') ?: hash('sha256', $r->getContent())], ['type' => $type, 'payload' => $r->all()]);
        if ($event->status !== 'processed') {
            $p = $r->input('payload.payment.entity');
            if ($type === 'payment.captured' && $p && ($p['currency'] ?? 'INR') === 'INR') {
                Payments::captured($p['order_id'], $p['id'], (int) $p['amount'], $p['method'] ?? null, $p);
            }
            $event->update(['status' => 'processed', 'processed_at' => now()]);
        }

        return response()->json(['ok' => true]);
    }
}
