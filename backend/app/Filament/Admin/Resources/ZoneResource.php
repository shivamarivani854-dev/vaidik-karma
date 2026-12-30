<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Zone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ZoneResource extends StaffResource
{
    protected static ?string $model = Zone::class;

    protected static string $area = 'zones';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Delivery setup';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?string $navigationLabel = 'Delivery zones';

    protected static ?string $modelLabel = 'zone';

    protected static ?string $pluralModelLabel = 'Delivery zones';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('Name (English)')->required(),
            TextInput::make('name_hi')->label('Name (Hindi)')->required(),
            Select::make('city_id')->label('City')->relationship('city', 'name_en')->default(1)->required(),
            TagsInput::make('pincodes')->label('PIN codes')->helperText('Used when an address has no map pin.'),
            Field::rupees('delivery_fee_paise')->label('Delivery fee')->required()->default(4000),
            Field::rupees('free_above_paise')->label('Free delivery above')->required()->default(79900),
            Field::rupees('min_order_paise')->label('Minimum order')->required()->default(19900),
            Toggle::make('is_active')->label('Delivering here')->default(true),
            TextInput::make('paused_reason')->label('Message when paused')->placeholder('Rain today, deliveries restart at 4 pm'),
            Textarea::make('polygon')->label('Map area')->helperText('Corner points as [[lat, lng], …]')->rows(3)->rules(['nullable', 'json'])->columnSpanFull()
                ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state) : $state)->dehydrateStateUsing(fn ($state) => is_string($state) ? json_decode($state, true) : $state),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Zone')->description(fn (Zone $r) => $r->name_hi),
            TextColumn::make('pincodes')->label('PIN codes')->badge(),
            Field::money('delivery_fee_paise')->label('Fee'),
            Field::money('free_above_paise')->label('Free above'),
            Field::money('min_order_paise')->label('Minimum'),
            IconColumn::make('is_active')->label('Delivering')->boolean()->falseColor('gray'),
        ])->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageZone::route('/')];
    }
}
