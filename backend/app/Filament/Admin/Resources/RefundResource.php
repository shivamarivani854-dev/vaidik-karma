<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Payments\Refunds;
use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Refund;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RefundResource extends StaffResource
{
    protected static ?string $model = Refund::class;

    protected static string $area = 'refunds';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static ?string $navigationLabel = 'Refunds';

    protected static ?string $modelLabel = 'refund';

    protected static ?string $pluralModelLabel = 'Refunds';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->label('When')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('order.public_no')->label('Order')->searchable(),
            Field::money('amount_paise')->label('Amount'),
            TextColumn::make('reason')->wrap(),
            TextColumn::make('initiator.name')->label('Started by')->placeholder('Automatic'),
            TextColumn::make('way')->label('Goes to')->state(fn (Refund $r) => $r->payment_id ? 'Original payment' : 'UPI '.($r->upi_id ?: '(ask customer)')),
            TextColumn::make('status')->badge()->color(fn ($state) => ['processed' => 'success', 'failed' => 'danger', 'needs_approval' => 'warning'][$state] ?? 'gray')->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->defaultSort('id', 'desc')->filters([SelectFilter::make('status')->options(['needs_approval' => 'Needs approval', 'pending' => 'Pending', 'processed' => 'Processed', 'failed' => 'Failed'])])->recordActions([
            Action::make('approve')->color('success')->requiresConfirmation()->visible(fn (Refund $record) => $record->status === 'needs_approval' && self::may(true, 'approve_refunds'))
                ->action(fn (Refund $record) => self::attempt(fn () => Refunds::approve($record, auth('admin')->user()), 'Refund approved')),
            Action::make('retry')->requiresConfirmation()->visible(fn (Refund $record) => $record->status === 'failed' && $record->payment_id && self::may(true))
                ->action(fn (Refund $record) => self::attempt(fn () => Refunds::process($record), 'Tried again')),
            Action::make('paid')->label('Mark as sent')->visible(fn (Refund $record) => $record->status === 'pending' && ! $record->payment_id && self::may(true, 'approve_refunds'))
                ->schema([TextInput::make('upi_id')->label('Customer UPI ID')->required(), TextInput::make('reference')->label('UPI reference number')->required()])
                ->action(function (Refund $record, array $data) {
                    $record->update(['upi_id' => $data['upi_id']]);
                    self::attempt(fn () => Refunds::done($record, $data['reference']), 'Refund recorded');
                }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRefund::route('/')];
    }
}
