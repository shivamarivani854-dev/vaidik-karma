<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Identity\Staff;
use App\Filament\Support\StaffResource;
use App\Models\Admin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Spatie\Permission\Models\Role;

class StaffMemberResource extends StaffResource
{
    protected static ?string $model = Admin::class;

    protected static string $area = 'staff';

    protected static bool $creatable = true;

    protected static bool $editable = true;

    protected static string|\UnitEnum|null $navigationGroup = 'Settings';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $navigationLabel = 'Staff and riders';

    protected static ?string $modelLabel = 'staff member';

    protected static ?string $pluralModelLabel = 'Staff and riders';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            TextInput::make('phone')->tel(),
            TextInput::make('password')->password()->revealable()->minLength(12)->required(fn (string $operation) => $operation === 'create')->dehydrated(fn ($state) => filled($state))->helperText('At least 12 characters. Leave empty to keep the current one.'),
            Select::make('roles')->relationship('roles', 'name')->multiple()->preload()->required()->getOptionLabelFromRecordUsing(fn (Role $record) => Staff::ROLES[$record->name] ?? $record->name),
            Select::make('status')->options(['active' => 'Active', 'disabled' => 'Disabled'])->default('active')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable(),
            TextColumn::make('email'),
            TextColumn::make('roles.name')->badge()->formatStateUsing(fn ($state) => Staff::ROLES[$state] ?? $state),
            IconColumn::make('mfa')->label('2-step login')->state(fn (Admin $r) => (bool) $r->app_authentication_secret)->boolean()->falseColor('gray'),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->recordActions([self::editAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageStaffMember::route('/')];
    }
}
