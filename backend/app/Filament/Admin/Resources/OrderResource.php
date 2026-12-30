<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Money;
use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrderResource extends StaffResource
{
    protected static ?string $model = Order::class;

    protected static string $area = 'orders';

    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'public_no';

    /** The next step in the packing line, and what its button says. */
    public const STEPS = [
        'placed' => [S::Confirmed, 'Confirm order'],
        'confirmed' => [S::Packing, 'Start packing'],
        'packing' => [S::Packed, 'Mark as packed'],
        'delivery_failed' => [S::Packed, 'Send again'],
    ];

    public static function getNavigationBadge(): ?string
    {
        return (string) (Order::where('status', S::Placed)->count() ?: '') ?: null;
    }

    public static function table(Table $table): Table
    {
        $tz = 'Asia/Kolkata';

        return $table
            ->searchPlaceholder('Order, name or phone')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'zone', 'puja', 'slotTemplate')->withCount('items'))
            ->columns([
                TextColumn::make('public_no')->label('Order')->searchable(query: fn (Builder $query, string $search) => $query->where(fn ($q) => $q->where('public_no', 'like', '%'.strtoupper($search).'%')
                    ->orWhereHas('user', fn ($u) => $u->whereLike('name', "%{$search}%")->orWhere('phone', 'like', '%'.(preg_replace('/\D/', '', $search) ?: '-').'%'))))->weight('bold')->description(fn (Order $r) => $r->placed_at?->timezone($tz)->format('d M, g:i A')),
                TextColumn::make('address_snapshot.contact_name')->label('Customer')->description(fn (Order $r) => $r->zone->name_en),
                TextColumn::make('puja.name_en')->label('Puja')->placeholder('Shop order')->description(fn (Order $r) => $r->puja_at ? 'Starts '.$r->puja_at->timezone($tz)->format('d M, g:i A') : null),
                TextColumn::make('slot_starts_at')->label('Deliver')->state(fn (Order $r) => $r->slotLabel())->sortable()
                    ->color(fn (Order $r) => in_array($r->status, [S::Placed, S::Confirmed, S::Packing, S::Packed], true) && $r->slot_starts_at->lt(now()->addMinutes(30)) ? 'danger' : null),
                TextColumn::make('items_count')->label('Items')->alignEnd(),
                Field::money('total_paise')->label('Total')->description(fn (Order $r) => $r->isCod() ? 'Cash' : 'Online'),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('slot_starts_at')
            ->filters([
                SelectFilter::make('status')->options(S::class)->multiple(),
                SelectFilter::make('zone')->relationship('zone', 'name_en'),
            ])
            ->recordActions([self::stepAction()]);
    }

    public static function stepAction(): Action
    {
        return Action::make('step')
            ->label(fn (Order $record) => self::STEPS[$record->status->value][1] ?? '')
            ->visible(fn (Order $record) => isset(self::STEPS[$record->status->value]) && self::may(true))
            ->button()->size('sm')
            ->action(function (Order $record) {
                $me = auth('admin')->user();
                if ($record->status === S::Confirmed) {
                    $record->update(['packer_id' => $me->id]);
                }
                self::attempt(fn () => OrderFlow::move($record, self::STEPS[$record->status->value][0], 'admin', $me->id), 'Order updated');
            });
    }

    public static function infolist(Schema $schema): Schema
    {
        $money = fn (string $name, string $label) => TextEntry::make($name)->label($label)->formatStateUsing(fn ($state) => Money::format((int) $state));

        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Delivery')->columnSpan(2)->columns(2)->schema([
                    TextEntry::make('status')->badge(),
                    TextEntry::make('slot')->label('Deliver between')->state(fn (Order $record) => $record->slotLabel()),
                    TextEntry::make('puja.name_en')->label('Puja')->placeholder('Shop order'),
                    TextEntry::make('puja_at')->label('Puja starts')->dateTime('d M, g:i A', 'Asia/Kolkata')->placeholder('–'),
                    TextEntry::make('who')->label('Customer')->state(fn (Order $record) => $record->address_snapshot['contact_name'].', '.$record->address_snapshot['contact_phone']),
                    TextEntry::make('where')->label('Address')->state(fn (Order $record) => collect($record->address_snapshot)->only(['house', 'street_area', 'landmark', 'city', 'pincode'])->implode(', ')),
                    TextEntry::make('delivery.rider.name')->label('Rider')->placeholder('Not assigned'),
                    TextEntry::make('packer.name')->label('Packed by')->placeholder('–'),
                    TextEntry::make('attribution.pandit.display_name')->label('Pandit')->placeholder('None')->helperText(fn (Order $record) => $record->attribution ? "{$record->attribution->points} points".($record->attribution->flags ? ', held for review: '.implode(', ', $record->attribution->flags) : '') : null),
                ]),
                Section::make('Bill')->columnSpan(1)->schema([
                    $money('subtotal_paise', 'Items'), $money('discount_paise', 'Pandit discount'), $money('delivery_fee_paise', 'Delivery'), $money('cod_fee_paise', 'COD charge'), $money('points_paise', 'Paid with points'),
                    $money('total_paise', 'Total')->weight('bold')->size('lg'), $money('refunded_paise', 'Refunded'),
                    TextEntry::make('payment_method')->label('Payment')->formatStateUsing(fn ($state) => $state === 'cod' ? 'Cash on delivery' : 'Online'),
                ])->inlineLabel(),
            ]),
            Section::make('History')->columnSpanFull()->collapsed()->schema([View::make('filament.order-history')->viewData(fn (Order $record) => ['rows' => $record->history])]),
        ]);
    }

    public static function getRelations(): array
    {
        return [Relations\OrderItems::class, Relations\OrderIssues::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListOrders::route('/'), 'view' => Pages\ViewOrder::route('/{record}')];
    }
}
