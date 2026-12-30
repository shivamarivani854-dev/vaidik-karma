<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\SlotTemplate;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SlotResource extends StaffResource
{
    protected static ?string $model = SlotTemplate::class;

    protected static string $area = 'zones';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Delivery setup';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?string $navigationLabel = 'Delivery slots';

    protected static ?string $modelLabel = 'slot';

    protected static ?string $pluralModelLabel = 'Delivery slots';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('starts_at')->label('Starts')->placeholder('06:00')->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->required(),
            TextInput::make('ends_at')->label('Ends')->placeholder('08:00')->regex('/^([01]\d|2[0-3]):[0-5]\d$/')->required(),
            TextInput::make('capacity')->label('Orders per zone')->numeric()->minValue(0)->required(),
            Toggle::make('is_active')->label('In use')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('starts_at')->label('Starts'),
            TextColumn::make('ends_at')->label('Ends'),
            TextColumn::make('capacity')->label('Orders per zone'),
            IconColumn::make('is_active')->label('In use')->boolean()->falseColor('gray'),
        ])->defaultSort('starts_at')->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageSlot::route('/')];
    }
}
