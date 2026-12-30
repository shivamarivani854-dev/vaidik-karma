<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\PointLedger;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PointLedgerResource extends StaffResource
{
    protected static ?string $model = PointLedger::class;

    protected static string $area = 'points';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Pandits';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $navigationLabel = 'Points ledger';

    protected static ?string $modelLabel = 'ledger entry';

    protected static ?string $pluralModelLabel = 'Points ledger';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('created_at')->label('When')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('pandit.display_name')->label('Pandit')->searchable(),
            TextColumn::make('entry_type')->label('Entry')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
            TextColumn::make('points')->alignEnd()->color(fn ($state) => $state < 0 ? 'danger' : 'success'),
            TextColumn::make('bucket')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
            TextColumn::make('order.public_no')->label('Order')->placeholder('–'),
            TextColumn::make('reason')->placeholder('–')->wrap(),
        ])->defaultSort('id', 'desc')->filters([SelectFilter::make('pandit')->relationship('pandit', 'display_name')->searchable()->preload(), SelectFilter::make('bucket')->options(['pending' => 'Pending', 'held' => 'Held', 'available' => 'Available'])]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePointLedger::route('/')];
    }
}
