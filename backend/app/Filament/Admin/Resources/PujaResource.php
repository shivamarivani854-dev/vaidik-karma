<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\Puja;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PujaResource extends StaffResource
{
    protected static ?string $model = Puja::class;

    protected static string $area = 'catalog';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $navigationLabel = 'Pujas';

    protected static ?string $modelLabel = 'puja';

    protected static ?string $pluralModelLabel = 'Pujas';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('Name (English)')->required(),
            TextInput::make('name_hi')->label('Name (Hindi)')->required(),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
            Select::make('art')->label('Drawing used until there is a photo')->options(array_combine($a = ['kumkum', 'turmeric', 'thread', 'rice', 'supari', 'spice', 'camphor', 'sandal', 'diya', 'water', 'agarbatti', 'havan', 'flowers', 'leaf', 'coconut', 'fruit', 'banana', 'sweets', 'milk', 'ghee', 'honey', 'dryfruit', 'kalash', 'thali', 'bell', 'conch', 'cloth', 'cloth_yellow', 'cloth_white', 'wood', 'sesame', 'darbha', 'book', 'idol'], $a)),
            Textarea::make('description_en')->label('Description (English)')->rows(2),
            Textarea::make('description_hi')->label('Description (Hindi)')->rows(2),
            Toggle::make('is_solemn')->label('Solemn rite')->helperText('Shradh, Pind Daan: no festive or marketing messages.'),
            Toggle::make('is_active')->label('Shown in the app')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Puja')->searchable()->description(fn (Puja $r) => $r->name_hi),
            TextColumn::make('kits_count')->label('Kits')->counts('kits'),
            IconColumn::make('is_solemn')->label('Solemn')->boolean()->falseColor('gray'),
            IconColumn::make('is_active')->label('Shown')->boolean()->falseColor('gray'),
        ])->defaultSort('sort')->reorderable('sort')->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePuja::route('/')];
    }
}
