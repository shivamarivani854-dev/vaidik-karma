<?php

namespace App\Domain\Notifications;

use App\Domain\Orders\OrderStatus;
use App\Models\AppNotification;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pandit;
use App\Models\Ticket;
use App\Models\User;

/** Every message a customer or Pandit receives, in both languages. */
class Notifier
{
    private static function tell(User $u, string $type, array $en, array $hi, ?string $target = null): void
    {
        AppNotification::create(['user_id' => $u->id, 'type' => $type, 'title_en' => $en[0], 'body_en' => $en[1], 'title_hi' => $hi[0], 'body_hi' => $hi[1], 'target' => $target]);
        app(MessageChannel::class)->send('whatsapp', $u->phone, $type, []);
    }

    public static function orderMoved(Order $o): void
    {
        $no = $o->public_no;
        $m = match ($o->status) {
            OrderStatus::Placed => [['Order placed', "We have your order {$no}. It arrives {$o->slotLabel()}."], ['ऑर्डर मिल गया', "आपका ऑर्डर {$no} मिल गया। डिलीवरी {$o->slotLabel()}।"]],
            OrderStatus::Packed => [['Samagri packed', "Order {$no} is packed and checked."], ['सामग्री पैक हो गई', "ऑर्डर {$no} पैक और जाँच हो गया।"]],
            OrderStatus::OutForDelivery => [['On the way', "Order {$no} is on the way. Give the rider your delivery code."], ['रास्ते में है', "ऑर्डर {$no} रास्ते में है। राइडर को डिलीवरी कोड बताएं।"]],
            OrderStatus::Delivered => [['Delivered', 'Check your samagri. Tell us within 24 hours if anything is wrong.'], ['डिलीवर हो गया', 'सामग्री जाँच लें। कोई कमी हो तो 24 घंटे में बताएं।']],
            OrderStatus::DeliveryFailed => [['We could not deliver', "We could not reach you for order {$no}. We will call to fix a new time."], ['डिलीवरी नहीं हो पाई', "ऑर्डर {$no} के लिए संपर्क नहीं हो पाया। नया समय तय करने के लिए फोन करेंगे।"]],
            OrderStatus::Cancelled => [['Order cancelled', "Order {$no} is cancelled. Any payment goes back to the same account."], ['ऑर्डर रद्द', "ऑर्डर {$no} रद्द हो गया। भुगतान उसी खाते में लौटेगा।"]],
            default => null,
        };
        if ($m) {
            self::tell($o->user, 'order_'.$o->status->value, $m[0], $m[1], "/order/{$o->public_id}");
        }
        $a = $o->attribution()->with('pandit.user')->first();
        if ($a && $a->points > 0 && $o->status === OrderStatus::Placed) {
            self::tell($a->pandit->user, 'referral_placed', ['New referred order', "{$a->points} points will be yours after delivery."], ['नया रेफरल ऑर्डर', "डिलीवरी के बाद {$a->points} अंक आपके होंगे।"], '/pandit/referrals');
        }
        if ($a && $a->points > 0 && $o->status === OrderStatus::Completed && $a->pandit->isVerified()) {
            self::tell($a->pandit->user, 'points_released', ['Points added', "{$a->points} points are ready to spend."], ['अंक जुड़ गए', "{$a->points} अंक खर्च के लिए तैयार हैं।"], '/pandit/points');
        }
    }

    public static function itemRemoved(OrderItem $i): void
    {
        self::tell($i->order->user, 'item_removed', ['One item is not available', "{$i->name_en} was removed from order {$i->order->public_no}. You will not be charged for it."], ['एक सामग्री उपलब्ध नहीं', "ऑर्डर {$i->order->public_no} से {$i->name_hi} हटाया गया। इसका पैसा नहीं लगेगा।"], "/order/{$i->order->public_id}");
    }

    public static function itemSubstituted(OrderItem $i): void
    {
        self::tell($i->order->user, 'item_substituted', ['One item was replaced', "We packed {$i->name_en} in order {$i->order->public_no} because your choice ran out."], ['एक सामग्री बदली गई', "ऑर्डर {$i->order->public_no} में {$i->name_hi} रखा गया, क्योंकि आपकी चुनी सामग्री खत्म हो गई।"], "/order/{$i->order->public_id}");
    }

    public static function quoteReady(ListUpload $u): void
    {
        self::tell($u->user, 'quote_ready', ['Your list is priced', 'Check the items and order in one tap.'], ['आपकी सूची का दाम तैयार', 'सामग्री देखें और एक टैप में ऑर्डर करें।'], "/upload/{$u->public_id}");
    }

    public static function reuploadNeeded(ListUpload $u): void
    {
        self::tell($u->user, 'reupload', ['Please send the photo again', (string) $u->status_reason], ['फोटो दोबारा भेजें', (string) $u->status_reason], "/upload/{$u->public_id}");
    }

    public static function panditVerified(Pandit $p): void
    {
        self::tell($p->user, 'pandit_verified', ['You are verified', 'Your profile now shows the Verified badge, and held points are released.'], ['आप सत्यापित हैं', 'आपकी प्रोफ़ाइल पर सत्यापित चिह्न आ गया और रुके हुए अंक जारी हुए।'], '/pandit');
    }

    public static function panditStopped(Pandit $p): void
    {
        self::tell($p->user, 'pandit_stopped', ['Your Pandit profile is paused', (string) $p->status_reason], ['आपकी पंडित प्रोफ़ाइल रोकी गई', (string) $p->status_reason], '/pandit');
    }

    public static function bookingFor(Lead $l): void
    {
        if ($l->pandit) {
            self::tell($l->pandit->user, 'booking_new', ['New puja request', ($l->puja?->name_en ?? 'Puja').' in '.($l->area ?: 'Lucknow').'. Accept or decline.'], ['नया पूजा अनुरोध', ($l->puja?->name_hi ?? 'पूजा').', '.($l->area ?: 'लखनऊ').'। स्वीकार या मना करें।'], '/pandit/bookings');
        }
    }

    public static function bookingAnswered(Lead $l): void
    {
        $ok = $l->pandit_response === 'accepted';
        self::tell($l->user, 'booking_answered', $ok ? ['Pandit ji accepted', 'We will call you to confirm the details.'] : ['Finding another Pandit', 'The Pandit you chose is not free. We will call with another.'], $ok ? ['पंडित जी ने स्वीकार किया', 'विवरण पक्का करने के लिए हम फोन करेंगे।'] : ['दूसरे पंडित जी खोज रहे हैं', 'चुने गए पंडित जी उपलब्ध नहीं हैं। हम दूसरे के साथ फोन करेंगे।'], '/requests');
    }

    public static function ticketReply(Ticket $t): void
    {
        self::tell($t->user, 'ticket_reply', ['We replied', "New reply on {$t->number}."], ['जवाब आया है', "{$t->number} पर नया जवाब।"], "/help/{$t->public_id}");
    }
}
