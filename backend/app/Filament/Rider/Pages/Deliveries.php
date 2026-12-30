<?php

namespace App\Filament\Rider\Pages;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Problem;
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
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $slug = '/';

    protected static ?string $title = 'My deliveries';

    protected string $view = 'filament.rider';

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
        return Action::make('start')->label('Start delivery')->size('xl')->action(fn (array $arguments) => $this->attempt(fn () => OrderFlow::move($this->mine($arguments)->order, S::OutForDelivery, 'rider', auth('admin')->id()), 'Customer has been told you are on the way'));
    }

    public function deliverAction(): Action
    {
        return Action::make('deliver')->label('Deliver')->size('xl')->color('success')->modalHeading('Finish delivery')->schema(function (array $arguments) {
            $cod = $this->mine($arguments)->order->isCod();

            return array_values(array_filter([
                TextInput::make('otp')->label('Delivery code from the customer')->placeholder('4 digits')->inputMode('numeric')->length(4)->requiredWithout('photo')->validationMessages(['required_without' => 'Enter the code, or take a photo instead.']),
                FileUpload::make('photo')->label('No code? Take a photo of the parcel at the door')->image()->disk('local')->directory('proof')->maxSize(8192),
                $cod ? Select::make('method')->label('How did they pay?')->options(['cash' => 'Cash', 'upi_qr' => 'UPI QR'])->required() : null,
            ]));
        })->action(function (array $arguments, array $data) {
            $d = $this->mine($arguments);
            $this->attempt(function () use ($d, $data) {
                if (filled($data['otp'] ?? null)) {
                    if ($d->otp_attempts >= 5) {
                        throw new Problem('OTP_LOCKED', 'Too many wrong codes. Take a photo instead.');
                    }
                    if (! hash_equals((string) $d->otp_encrypted, (string) $data['otp'])) {
                        $d->increment('otp_attempts');
                        throw new Problem('OTP_WRONG', 'That code is not right. Ask the customer to open the order in the app.');
                    }
                }
                $d->update(['proof_photo' => $data['photo'] ?? null] + ($d->order->isCod() ? ['cod_collected_paise' => $d->order->total_paise, 'collection_method' => $data['method']] : []));
                OrderFlow::move($d->order, S::Delivered, 'rider', auth('admin')->id(), filled($data['otp'] ?? null) ? 'Delivery code' : 'Photo proof');
            }, 'Delivered');
        });
    }

    public function failAction(): Action
    {
        return Action::make('fail')->label('Could not deliver')->color('gray')->schema([
            Select::make('reason')->options(['Not reachable after 3 calls' => 'Not reachable after 3 calls', 'Wrong address' => 'Wrong address', 'Customer refused' => 'Customer refused', 'Asked for another time' => 'Asked for another time'])->required(),
        ])->action(function (array $arguments, array $data) {
            $d = $this->mine($arguments);
            $this->attempt(function () use ($d, $data) {
                $d->update(['failure_reason' => $data['reason']]);
                OrderFlow::move($d->order, S::DeliveryFailed, 'rider', auth('admin')->id(), $data['reason']);
            }, 'The office will call the customer');
        });
    }
}
