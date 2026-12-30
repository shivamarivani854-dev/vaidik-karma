<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\Festival;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FestivalResource extends StaffResource
{
    protected static ?string $model = Festival::class;

    protected static string $area = 'content';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'App content';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?string $navigationLabel = 'Festivals';

    protected static ?string $modelLabel = 'festival';

    protected static ?string $pluralModelLabel = 'Festivals';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name_en')->label('Name (English)')->required(),
            TextInput::make('name_hi')->label('Name (Hindi)')->required(),
            DatePicker::make('date')->required(),
            Select::make('puja_id')->label('Linked puja')->relationship('puja', 'name_en'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name_en')->label('Festival')->description(fn (Festival $r) => $r->name_hi),
            TextColumn::make('date')->date('D, d M Y')->sortable(),
            TextColumn::make('puja.name_en')->label('Linked puja'),
        ])->defaultSort('date')->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageFestival::route('/')];
    }
}
