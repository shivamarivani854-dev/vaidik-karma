<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Pandits\Pandits;
use App\Filament\Support\StaffResource;
use App\Models\PointAdjustment;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PointAdjustmentResource extends StaffResource
{
    protected static ?string $model = PointAdjustment::class;

    protected static string $area = 'points';

    protected static bool $creatable = true;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Pandits';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static ?string $navigationLabel = 'Points adjustments';

    protected static ?string $modelLabel = 'points adjustment';

    protected static ?string $pluralModelLabel = 'Points adjustments';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('pandit_id')->label('Pandit')->relationship('pandit', 'display_name')->searchable()->preload()->required(),
            TextInput::make('points')->numeric()->integer()->notIn([0])->helperText('Use a minus sign to take points away.')->required(),
            TextInput::make('reason')->required()->minLength(5)->columnSpanFull(),
            Hidden::make('requested_by')->default(fn () => auth('admin')->id()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('pandit.display_name')->label('Pandit')->searchable(),
            TextColumn::make('points')->alignEnd()->color(fn ($state) => $state < 0 ? 'danger' : 'success'),
            TextColumn::make('reason')->wrap(),
            TextColumn::make('requester.name')->label('Asked by'),
            TextColumn::make('approver.name')->label('Approved by')->placeholder('–'),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->defaultSort('id', 'desc')->recordActions([
            Action::make('approve')->color('success')->requiresConfirmation()->visible(fn (PointAdjustment $record) => $record->status === 'requested' && self::may(true, 'approve_points'))
                ->action(fn (PointAdjustment $record) => self::attempt(fn () => Pandits::approveAdjustment($record, auth('admin')->user()), 'Points updated')),
            Action::make('refuse')->color('danger')->requiresConfirmation()->visible(fn (PointAdjustment $record) => $record->status === 'requested' && self::may(true, 'approve_points'))
                ->action(fn (PointAdjustment $record) => $record->update(['status' => 'refused', 'approved_by' => auth('admin')->id()])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManagePointAdjustment::route('/')];
    }
}
