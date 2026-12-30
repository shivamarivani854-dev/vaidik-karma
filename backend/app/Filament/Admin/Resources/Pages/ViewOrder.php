<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Payments\Refunds;
use App\Filament\Admin\Resources\OrderResource;
use App\Filament\Support\Field;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\URL;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Order '.$this->record->public_no;
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderResource::stepAction(),
            Action::make('invoice')->label('Invoice')->color('gray')->visible(fn (Order $record) => $record->invoices()->where('type', 'invoice')->exists())
                ->url(fn (Order $record) => URL::temporarySignedRoute('invoice', now()->addHour(), ['invoice' => $record->invoices()->where('type', 'invoice')->value('id')]), shouldOpenInNewTab: true),
            ActionGroup::make([
                Action::make('cancel')->label('Cancel order')->color('danger')->visible(fn (Order $record) => in_array($record->status, [S::Placed, S::Confirmed, S::Packing], true) && OrderResource::may(true, 'cancel_order'))
                    ->schema([
                        TextInput::make('reason')->required(),
                        Field::rupees('refund')->label('Amount to refund')->helperText('After packing starts, fresh items are charged. Leave empty to refund everything.')->visible(fn (Order $record) => $record->status === S::Packing && ! $record->isCod()),
                    ])
                    ->action(fn (Order $record, array $data) => OrderResource::attempt(fn () => OrderFlow::cancel($record, 'admin', auth('admin')->id(), $data['reason'], $data['refund'] ?? null), 'Order cancelled')),
                Action::make('refund')->label('Refund an amount')->visible(fn (Order $record) => $record->capturedPayment() !== null && OrderResource::may(true, 'refunds'))
                    ->schema([Field::rupees('amount')->required(), TextInput::make('reason')->required()])
                    ->action(fn (Order $record, array $data) => OrderResource::attempt(fn () => Refunds::request($record, (int) $data['amount'], $data['reason'], auth('admin')->user()), 'Refund started. Large refunds wait for Finance.')),
                Action::make('returned')->label('Refused, take back')->color('danger')->requiresConfirmation()->visible(fn (Order $record) => $record->status === S::DeliveryFailed && OrderResource::may(true))
                    ->action(fn (Order $record) => OrderResource::attempt(fn () => OrderFlow::move($record, S::Refunded, 'admin', auth('admin')->id(), 'Refused or returned'), 'Order returned')),
            ]),
        ];
    }
}
