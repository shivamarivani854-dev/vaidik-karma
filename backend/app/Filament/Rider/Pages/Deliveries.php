<?php

namespace App\Filament\Rider\Pages;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Problem;
use App\Filament\Support\Speaks;
use App\Models\Delivery;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** The rider's phone screen: today's stops in slot order, one big button each. */
class Deliveries extends Page
{
    use Speaks;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $slug = '/';

    protected string $view = 'filament.rider';

    public function getTitle(): string
    {
        return $this->say('My deliveries', 'मेरी डिलीवरी');
    }

    public static function getNavigationLabel(): string
    {
        return 'डिलीवरी / Deliveries';
    }

    public function deliveries(): Collection
    {
        return Delivery::where('rider_id', auth('admin')->id())->whereHas('order', fn ($q) => $q->whereIn('status', [S::Packed, S::OutForDelivery, S::Confirmed, S::Packing]))->with('order.puja', 'order.zone')->get()->sortBy('order.slot_starts_at')->values();
    }

    public function cashInHand(): int
    {
        return (int) Delivery::where('rider_id', auth('admin')->id())->where('collection_method', 'cash')->whereNull('cod_settlement_id')->sum('cod_collected_paise');
    }

    /** Riders can only ever touch their own deliveries. */
    private function mine(array $args): Delivery
    {
        return Delivery::where('rider_id', auth('admin')->id())->with('order')->findOrFail($args['id'] ?? 0);
    }

    private function attempt(callable $work, string $done): void
    {
        try {
            $work();
            Notification::make()->success()->title($done)->send();
        } catch (Problem $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    public function startAction(): Action
    {
        return Action::make('start')->label(fn () => $this->say('Start delivery', 'डिलीवरी शुरू करें'))->size('xl')->action(fn (array $arguments) => $this->attempt(fn () => OrderFlow::move($this->mine($arguments)->order, S::OutForDelivery, 'rider', auth('admin')->id()), $this->say('Customer has been told you are on the way', 'ग्राहक को बता दिया कि आप निकल चुके हैं')));
    }

    public function deliverAction(): Action
    {
        return Action::make('deliver')->label(fn () => $this->say('Deliver', 'सामान दे दिया'))->size('xl')->color('success')->modalHeading(fn () => $this->say('Finish delivery', 'डिलीवरी पूरी करें'))->modalSubmitActionLabel(fn () => $this->say('Finish', 'पूरा करें'))->schema(function (array $arguments) {
            $cod = $this->mine($arguments)->order->isCod();

            return array_values(array_filter([
                TextInput::make('otp')->label($this->say('Delivery code from the customer', 'ग्राहक से डिलीवरी कोड लें'))->placeholder($this->say('4 digits', '4 अंक'))->inputMode('numeric')->length(4)->requiredWithout('photo')->validationMessages(['required_without' => $this->say('Enter the code, or take a photo instead.', 'कोड डालें, या फोटो लें।')]),
                FileUpload::make('photo')->label($this->say('No code? Take a photo of the parcel at the door', 'कोड नहीं? दरवाज़े पर सामान की फोटो लें'))->image()->disk('local')->directory('proof')->maxSize(8192),
                $cod ? Select::make('method')->label($this->say('How did they pay?', 'भुगतान कैसे किया?'))->options(['cash' => $this->say('Cash', 'नकद'), 'upi_qr' => 'UPI'])->required() : null,
            ]));
        })->action(function (array $arguments, array $data) {
            $d = $this->mine($arguments);
            $this->attempt(function () use ($d, $data) {
                if (filled($data['otp'] ?? null)) {
                    if ($d->otp_attempts >= 5) {
                        throw new Problem('OTP_LOCKED', $this->say('Too many wrong codes. Take a photo instead.', 'कई बार गलत कोड। फोटो लेकर पूरा करें।'));
                    }
                    if (! hash_equals((string) $d->otp_encrypted, (string) $data['otp'])) {
                        $d->increment('otp_attempts');
                        throw new Problem('OTP_WRONG', $this->say('That code is not right. Ask the customer to open the order in the app.', 'कोड सही नहीं है। ग्राहक से ऐप में ऑर्डर खोलने को कहें।'));
                    }
                }
                $d->update(['proof_photo' => $data['photo'] ?? null] + ($d->order->isCod() ? ['cod_collected_paise' => $d->order->total_paise, 'collection_method' => $data['method']] : []));
                OrderFlow::move($d->order, S::Delivered, 'rider', auth('admin')->id(), filled($data['otp'] ?? null) ? 'Delivery code' : 'Photo proof');
            }, $this->say('Delivered', 'डिलीवरी पूरी हुई'));
        });
    }

    public function failAction(): Action
    {
        return Action::make('fail')->label(fn () => $this->say('Could not deliver', 'डिलीवरी नहीं हो पाई'))->color('gray')->schema([
            Select::make('reason')->label(fn () => $this->say('Why?', 'क्यों?'))->options(fn () => ['Not reachable after 3 calls' => $this->say('Not reachable after 3 calls', '3 बार फोन किया, नहीं मिले'), 'Wrong address' => $this->say('Wrong address', 'पता गलत है'), 'Customer refused' => $this->say('Customer refused', 'ग्राहक ने मना किया'), 'Asked for another time' => $this->say('Asked for another time', 'दूसरे समय बुलाया')])->required(),
        ])->action(function (array $arguments, array $data) {
            $d = $this->mine($arguments);
            $this->attempt(function () use ($d, $data) {
                $d->update(['failure_reason' => $data['reason']]);
                OrderFlow::move($d->order, S::DeliveryFailed, 'rider', auth('admin')->id(), $data['reason']);
            }, $this->say('The office will call the customer', 'ऑफिस ग्राहक को फोन करेगा'));
        });
    }
}
