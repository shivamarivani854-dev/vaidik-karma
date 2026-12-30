<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Shared\Audit;
use App\Filament\Support\StaffResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomerResource extends StaffResource
{
    protected static ?string $model = User::class;

    protected static string $area = 'customers';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Customers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Customers';

    protected static ?string $modelLabel = 'customer';

    protected static ?string $pluralModelLabel = 'Customers';

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->searchable()->placeholder('No name yet'),
            TextColumn::make('phone')->searchable()->formatStateUsing(fn (User $r) => self::may(true) ? $r->phone : $r->maskedPhone()),
            TextColumn::make('orders_count')->label('Orders')->counts('orders')->alignEnd(),
            TextColumn::make('cod_refusals')->label('Refused COD')->alignEnd(),
            IconColumn::make('pandit')->label('Pandit')->state(fn (User $r) => (bool) $r->pandit)->boolean()->falseColor('gray'),
            TextColumn::make('created_at')->label('Joined')->date('d M Y')->sortable(),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->modifyQueryUsing(fn (Builder $query) => $query->with('pandit'))->defaultSort('id', 'desc')->filters([Filter::make('deletion')->label('Asked to delete account')->query(fn (Builder $query) => $query->whereNotNull('deletion_requested_at'))])->recordActions([
            Action::make('logout')->label('Log out all devices')->requiresConfirmation()->visible(fn () => self::may(true))->action(function (User $record) {
                $record->tokens()->delete();
                Audit::log('customer.logged_out', $record);
            }),
            Action::make('block')->label(fn (User $record) => $record->status === 'blocked' ? 'Unblock' : 'Block')->color('danger')->requiresConfirmation()->visible(fn () => self::may(true))->schema([TextInput::make('reason')->required()])->action(function (User $record, array $data) {
                $record->update(['status' => $record->status === 'blocked' ? 'active' : 'blocked']);
                $record->tokens()->delete();
                Audit::log('customer.'.$record->status, $record, null, null, $data['reason']);
            }),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCustomer::route('/')];
    }
}
