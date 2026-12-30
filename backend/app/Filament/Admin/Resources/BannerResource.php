<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\Banner;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class BannerResource extends StaffResource
{
    protected static ?string $model = Banner::class;

    protected static string $area = 'content';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'App content';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Banners';

    protected static ?string $modelLabel = 'banner';

    protected static ?string $pluralModelLabel = 'Banners';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title_en')->label('Title (English)')->required()->maxLength(60),
            TextInput::make('title_hi')->label('Title (Hindi)')->required()->maxLength(60),
            TextInput::make('body_en')->label('Text (English)')->maxLength(120),
            TextInput::make('body_hi')->label('Text (Hindi)')->maxLength(120),
            Select::make('art')->label('Drawing used until there is a photo')->options(array_combine($a = ['kumkum', 'turmeric', 'thread', 'rice', 'supari', 'spice', 'camphor', 'sandal', 'diya', 'water', 'agarbatti', 'havan', 'flowers', 'leaf', 'coconut', 'fruit', 'banana', 'sweets', 'milk', 'ghee', 'honey', 'dryfruit', 'kalash', 'thali', 'bell', 'conch', 'cloth', 'cloth_yellow', 'cloth_white', 'wood', 'sesame', 'darbha', 'book', 'idol'], $a)),
            TextInput::make('target')->label('Opens')->placeholder('/puja/lakshmi-puja'),
            DateTimePicker::make('starts_at')->timezone('Asia/Kolkata'),
            DateTimePicker::make('ends_at')->timezone('Asia/Kolkata')->after('starts_at'),
            Toggle::make('is_active')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('title_en')->label('Title')->description(fn (Banner $r) => $r->title_hi),
            TextColumn::make('target')->label('Opens'),
            TextColumn::make('starts_at')->dateTime('d M, g:i A', 'Asia/Kolkata')->placeholder('Now'),
            TextColumn::make('ends_at')->dateTime('d M, g:i A', 'Asia/Kolkata')->placeholder('No end'),
            ToggleColumn::make('is_active')->label('On')->disabled(fn () => ! self::may(true)),
        ])->reorderable('sort')->defaultSort('sort')->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageBanner::route('/')];
    }
}
