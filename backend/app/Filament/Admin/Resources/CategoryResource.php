<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\Field;
use App\Filament\Support\StaffResource;
use App\Models\Category;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CategoryResource extends StaffResource
{
    protected static ?string $model = Category::class;

    protected static string $area = 'catalog';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Catalog';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Categories';

    protected static ?string $modelLabel = 'category';

    protected static ?string $pluralModelLabel = 'Categories';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('Name (English)')->required(),
            TextInput::make('name_hi')->label('Name (Hindi)')->required(),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->alphaDash(),
            TextInput::make('sort')->numeric()->default(0),
            Field::percent('discount_rate_bp')->label('Pandit discount')->helperText('Leave empty to use the general rule. 0 means no discount.'),
            Field::percent('points_rate_bp')->label('Pandit points')->helperText('Leave empty to use the rate of the Pandit\'s tier.'),
            Toggle::make('is_active')->label('Shown in the app')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Name')->searchable()->description(fn (Category $r) => $r->name_hi),
            TextColumn::make('products_count')->label('Products')->counts('products'),
            TextColumn::make('discount_rate_bp')->label('Discount')->formatStateUsing(fn ($state) => $state / 100 .'%')->placeholder('General rule'),
            TextColumn::make('points_rate_bp')->label('Points')->formatStateUsing(fn ($state) => $state / 100 .'%')->placeholder('Tier rate'),
            IconColumn::make('is_active')->label('Shown')->boolean()->falseColor('gray'),
        ])->defaultSort('sort')->reorderable('sort')->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCategory::route('/')];
    }
}
