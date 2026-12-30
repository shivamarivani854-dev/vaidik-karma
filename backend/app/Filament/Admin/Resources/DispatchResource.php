<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Money;
use App\Filament\Support\StaffResource;
use App\Models\Admin;
use App\Models\Delivery;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DispatchResource extends StaffResource
{
    protected static ?string $model = Delivery::class;

    protected static string $area = 'deliveries';

    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?string $navigationLabel = 'Dispatch';

    protected static ?string $slug = 'dispatch';

    protected static ?int $navigationSort = 4;

    private static function rider(): Select
    {
        return Select::make('rider_id')->label('Rider')->options(fn () => Admin::role('rider', 'admin')->where('status', 'active')->pluck('name', 'id'))->required();
    }

    private static function assign(Delivery $d, int $rider): void
    {
        if (in_array($d->status, ['unassigned', 'assigned'], true)) {
            $d->update(['rider_id' => $rider, 'status' => 'assigned']);
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('order.zone', 'rider')->join('orders', 'orders.id', '=', 'deliveries.order_id')->orderBy('orders.slot_starts_at')->select('deliveries.*'))
            ->columns([
                TextColumn::make('order.slot_starts_at')->label('Slot')->state(fn (Delivery $r) => $r->order->slotLabel())->color(fn (Delivery $r) => $r->status !== 'delivered' && $r->order->slot_starts_at->lt(now()->addMinutes(30)) ? 'danger' : null),
                TextColumn::make('order.public_no')->label('Order')->weight('bold')->url(fn (Delivery $r) => OrderResource::may() ? OrderResource::getUrl('view', ['record' => $r->order]) : null),
                TextColumn::make('order.zone.name_en')->label('Zone')->description(fn (Delivery $r) => $r->order->address_snapshot['street_area'].', '.$r->order->address_snapshot['landmark']),
                TextColumn::make('collect')->label('To collect')->alignEnd()->state(fn (Delivery $r) => $r->order->isCod() ? Money::format($r->order->total_paise) : 'Paid'),
                TextColumn::make('order.status')->label('Order is')->badge(),
                TextColumn::make('rider.name')->label('Rider')->placeholder('Not assigned'),
                TextColumn::make('status')->label('Delivery')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state)))->description(fn (Delivery $r) => $r->failure_reason),
            ])
            ->filters([
                Filter::make('open')->label('Still to deliver')->default()->query(fn (Builder $query) => $query->whereHas('order', fn ($q) => $q->whereIn('status', S::open()))),
                SelectFilter::make('rider')->relationship('rider', 'name', fn (Builder $query) => $query->role('rider', 'admin')),
            ])
            ->recordActions([
                Action::make('assign')->label(fn (Delivery $record) => $record->rider_id ? 'Change rider' : 'Assign rider')->visible(fn (Delivery $record) => in_array($record->status, ['unassigned', 'assigned'], true) && self::may(true))
                    ->schema([self::rider()])->action(fn (Delivery $record, array $data) => self::assign($record, (int) $data['rider_id'])),
            ])
            ->toolbarActions([
                BulkAction::make('assignMany')->label('Assign rider')->visible(fn () => self::may(true))->schema([self::rider()])->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, array $data) => $records->each(fn (Delivery $d) => self::assign($d, (int) $data['rider_id']))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListDispatch::route('/')];
    }
}
