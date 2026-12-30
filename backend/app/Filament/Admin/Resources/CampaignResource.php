<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\Campaign;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CampaignResource extends StaffResource
{
    protected static ?string $model = Campaign::class;

    protected static string $area = 'points';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Pandits';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $navigationLabel = 'Points campaigns';

    protected static ?string $modelLabel = 'points campaign';

    protected static ?string $pluralModelLabel = 'Points campaigns';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('multiplier')->label('Points multiplier')->numeric()->minValue(1)->maxValue(5)->step(0.25)->default(2)->required(),
            DateTimePicker::make('starts_at')->timezone('Asia/Kolkata')->required(),
            DateTimePicker::make('ends_at')->timezone('Asia/Kolkata')->after('starts_at')->required(),
            TextInput::make('budget_points')->label('Budget for bonus points')->helperText('When it runs out, orders earn the normal rate.')->numeric()->minValue(1)->required(),
            Toggle::make('is_active')->label('On')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name'),
            TextColumn::make('multiplier')->suffix('×'),
            TextColumn::make('starts_at')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('ends_at')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('used_points')->label('Bonus used')->formatStateUsing(fn (Campaign $r) => "{$r->used_points} of {$r->budget_points}"),
            IconColumn::make('is_active')->label('On')->boolean()->falseColor('gray'),
        ])->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCampaign::route('/')];
    }
}
