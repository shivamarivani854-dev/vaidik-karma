<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Shared\Money;
use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Admin;
use App\Models\CodSettlement;
use App\Models\Delivery;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SettlementResource extends StaffResource
{
    protected static ?string $model = CodSettlement::class;

    protected static string $area = 'settlements';

    protected static bool $creatable = true;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $navigationLabel = 'Cash settlement';

    protected static ?string $modelLabel = 'settlement';

    protected static ?string $pluralModelLabel = 'Cash settlement';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('rider_id')->label('Rider')->options(fn () => Admin::role('rider', 'admin')->pluck('name', 'id'))->required()->live()
                ->afterStateUpdated(fn ($state, $set) => $set('expected', Money::format(self::due((int) $state)->sum('cod_collected_paise')))),
            TextInput::make('expected')->label('Cash the rider should have')->disabled()->dehydrated(false)->placeholder('Choose a rider'),
            Field::rupees('received_paise')->label('Cash received')->required(),
            TextInput::make('note')->helperText('Say why if the amounts differ.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('date')->date('d M Y'),
            TextColumn::make('rider.name')->label('Rider'),
            Field::money('expected_paise')->label('Expected'),
            Field::money('received_paise')->label('Received'),
            Field::money('variance_paise')->label('Difference')->color(fn ($state) => $state < 0 ? 'danger' : null),
            TextColumn::make('note')->placeholder('–')->wrap(),
            TextColumn::make('settler.name')->label('Taken by'),
        ])->defaultSort('id', 'desc');
    }

    /** Cash deliveries by this rider that have not been handed over yet. */
    public static function due(int $riderId): Builder
    {
        return Delivery::query()->where('rider_id', $riderId)->where('collection_method', 'cash')->where('cod_collected_paise', '>', 0)->whereNull('cod_settlement_id');
    }

    public static function createAction(): CreateAction
    {
        return parent::createAction()->label('Take cash from a rider')->using(fn (array $data) => DB::transaction(function () use ($data) {
            $ids = self::due((int) $data['rider_id'])->lockForUpdate()->pluck('id');
            $expected = (int) Delivery::whereIn('id', $ids)->sum('cod_collected_paise');
            $row = CodSettlement::create([...$data, 'date' => now('Asia/Kolkata')->toDateString(), 'expected_paise' => $expected, 'variance_paise' => $data['received_paise'] - $expected, 'settled_by' => auth('admin')->id()]);
            Delivery::whereIn('id', $ids)->update(['cod_settlement_id' => $row->id]);

            return $row;
        }));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSettlement::route('/')];
    }
}
