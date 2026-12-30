<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Inventory\Stock;
use App\Filament\Support\StaffResource;
use App\Models\StockLevel;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockResource extends StaffResource
{
    protected static ?string $model = StockLevel::class;

    protected static string $area = 'stock';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static ?string $navigationLabel = 'Stock';

    protected static ?string $modelLabel = 'stock item';

    protected static ?string $pluralModelLabel = 'Stock';

    protected static ?int $navigationSort = 6;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('variant.product.name_en')->label('Item')->description(fn (StockLevel $r) => $r->variant->product->name_hi.', '.$r->variant->label_en)->searchable(query: fn (Builder $query, string $search) => $query->whereHas('variant.product', fn ($q) => $q->where('search_text', 'like', '%'.mb_strtolower($search).'%'))),
            TextColumn::make('availability_mode')->label('How it is stocked')->badge()->color(fn ($state) => $state === 'daily' ? 'success' : 'gray')->formatStateUsing(fn ($state) => $state === 'daily' ? 'Bought fresh daily' : 'On the shelf'),
            TextColumn::make('on_hand')->label('On shelf')->alignEnd()->formatStateUsing(fn (StockLevel $r, $state) => $r->availability_mode === 'daily' ? '–' : $state),
            TextColumn::make('reserved')->label('In open orders')->alignEnd(),
            TextColumn::make('free')->label('Can be sold')->alignEnd()->state(fn (StockLevel $r) => $r->availability_mode === 'daily' ? '–' : $r->on_hand - $r->reserved)->color(fn (StockLevel $r) => $r->availability_mode === 'stocked' && $r->on_hand - $r->reserved <= $r->reorder_level ? 'danger' : null),
            TextInputColumn::make('reorder_level')->label('Alert below')->type('number')->rules(['required', 'integer', 'min:0'])->disabled(fn () => ! self::may(true)),
            ToggleColumn::make('available_today')->label('Available today')->disabled(fn () => ! self::may(true)),
        ])->modifyQueryUsing(fn (Builder $query) => $query->with('variant.product'))
            ->filters([
                Filter::make('low')->label('Running low')->query(fn (Builder $query) => $query->where('availability_mode', 'stocked')->whereRaw('on_hand - reserved <= reorder_level')),
                SelectFilter::make('availability_mode')->label('How it is stocked')->options(['stocked' => 'On the shelf', 'daily' => 'Bought fresh daily']),
            ])
            ->recordActions([
                Action::make('adjust')->label('Update stock')->icon(Heroicon::OutlinedPlusCircle)->visible(fn (StockLevel $record) => self::may(true) && $record->availability_mode === 'stocked')->schema([
                    Select::make('type')->options(['purchase' => 'Received from supplier', 'wastage' => 'Damaged or wasted', 'count' => 'Correction after counting'])->default('purchase')->required(),
                    TextInput::make('qty')->label('Quantity')->helperText('Use a minus sign to reduce a correction. Wastage is always taken off.')->numeric()->required(),
                    TextInput::make('note')->maxLength(200),
                ])->action(fn (StockLevel $record, array $data) => self::attempt(fn () => Stock::adjust($record, $data['type'] === 'wastage' ? -abs((int) $data['qty']) : (int) $data['qty'], $data['type'], $data['note'] ?? null, auth('admin')->id()), 'Stock updated')),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStock::route('/')];
    }
}
