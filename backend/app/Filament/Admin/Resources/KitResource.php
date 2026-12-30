<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Shared\Money;
use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\KitTemplate;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KitResource extends StaffResource
{
    protected static ?string $model = KitTemplate::class;

    protected static string $area = 'catalog';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $navigationLabel = 'Kits';

    protected static ?string $modelLabel = 'kit';

    protected static ?string $pluralModelLabel = 'Kits';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('puja_id')->label('Puja')->relationship('puja', 'name_en')->required(),
            TextInput::make('name_en')->label('Name (English)')->required(),
            TextInput::make('name_hi')->label('Name (Hindi)')->required(),
            Toggle::make('is_default')->label('Main kit for this puja')->default(true),
            Repeater::make('items')->relationship()->label('Items')->columnSpanFull()->columns(6)->orderColumn('sort')->addActionLabel('Add an item')->schema([
                Field::variant()->label('Item')->required()->columnSpan(4),
                TextInput::make('default_qty')->label('Quantity')->numeric()->minValue(1)->default(1)->required(),
                Toggle::make('is_optional')->label('Optional')->inline(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Kit')->searchable()->description(fn (KitTemplate $r) => $r->name_hi),
            TextColumn::make('puja.name_en')->label('Puja'),
            TextColumn::make('items_count')->counts('items')->label('Items'),
            TextColumn::make('today')->label('Price today')->state(fn (KitTemplate $r) => Money::format($r->items->where('is_optional', false)->sum(fn ($i) => $i->default_qty * ($i->variant?->price_paise ?? 0))))->alignEnd(),
            IconColumn::make('is_default')->label('Main kit')->boolean()->falseColor('gray'),
        ])->modifyQueryUsing(fn (Builder $query) => $query->whereNull('pandit_id')->with('items.variant'))->recordActions([self::editAction()->modalWidth('5xl')]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageKit::route('/')];
    }
}
