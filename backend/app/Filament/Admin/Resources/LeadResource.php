<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Notifications\Notifier;
use App\Domain\Shared\Audit;
use App\Filament\Support\StaffResource;
use App\Models\Admin;
use App\Models\Lead;
use App\Models\Pandit;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LeadResource extends StaffResource
{
    protected static ?string $model = Lead::class;

    protected static string $area = 'leads';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Customers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static ?string $navigationLabel = 'Requests';

    protected static ?string $modelLabel = 'request';

    protected static ?string $pluralModelLabel = 'Requests';

    protected static ?int $navigationSort = 1;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
            TextColumn::make('user.name')->label('Customer')->placeholder('No name yet')->description(fn (Lead $r) => $r->user->phone),
            TextColumn::make('puja.name_en')->label('Puja')->placeholder('–'),
            TextColumn::make('pandit.display_name')->label('Pandit asked for')->placeholder('Anyone')->description(fn (Lead $r) => $r->pandit_response ? ucfirst($r->pandit_response) : null),
            TextColumn::make('preferred_at')->label('Wanted on')->dateTime('d M, g:i A', 'Asia/Kolkata')->placeholder('–'),
            TextColumn::make('sla_due_at')->label('Call by')->dateTime('d M, g:i A', 'Asia/Kolkata')->color(fn (Lead $r) => $r->status === 'new' && $r->sla_due_at?->isPast() ? 'danger' : null),
            TextColumn::make('assignee.name')->label('With')->placeholder('Nobody'),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->defaultSort('id', 'desc')
            // A lead handler only sees what is assigned to them.
            ->modifyQueryUsing(fn (Builder $query) => auth('admin')->user()->hasRole('jyotish_handler') ? $query->where('assigned_to', auth('admin')->id()) : $query)
            ->filters([SelectFilter::make('type')->options(self::TYPES), SelectFilter::make('status')->options(self::STATUSES)])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedEye)->modalHeading(fn (Lead $record) => self::TYPES[$record->type] ?? 'Request')
                    ->fillForm(fn (Lead $record) => $record->only(['status', 'assigned_to', 'pandit_id', 'outcome']))
                    ->schema(fn (Lead $record) => [
                        Grid::make(2)->schema(array_values(array_filter([
                            TextEntry::make('phone')->state($record->user->phone),
                            $record->area ? TextEntry::make('area')->state($record->area) : null,
                            ...collect($record->details ?? [])->filter()->map(fn ($v, $k) => TextEntry::make($k)->label(ucfirst(str_replace('_', ' ', $k)))->state($v))->values()->all(),
                        ]))),
                        Select::make('status')->options(self::STATUSES)->required(),
                        Select::make('assigned_to')->label('Assigned to')->options(fn () => Admin::role(['support_agent', 'jyotish_handler', 'pandit_relations', 'ops_manager'], 'admin')->pluck('name', 'id')),
                        Select::make('pandit_id')->label('Pandit')->options(fn () => Pandit::where('status', 'verified')->pluck('display_name', 'id'))->searchable(),
                        Textarea::make('outcome')->label('What happened on the call')->maxLength(500),
                    ])
                    ->action(function (Lead $record, array $data) {
                        $changed = $data['pandit_id'] && $data['pandit_id'] != $record->pandit_id;
                        $record->update($data + ($changed ? ['pandit_response' => null] : []));
                        if ($changed && $record->type === 'booking') {
                            Notifier::bookingFor($record->refresh());
                        }
                        Audit::log('lead.updated', $record, null, ['status' => $data['status']]);
                    })->visible(fn () => self::may(true)),
            ]);
    }

    private const TYPES = ['booking' => 'Book a puja', 'lagn' => 'Lagn Vichar', 'dosh' => 'Dosh Nivaran', 'kundali' => 'Kundali', 'callback' => 'Call back', 'expansion' => 'New area'];

    private const STATUSES = ['new' => 'New', 'assigned' => 'Assigned', 'contacted' => 'Contacted', 'confirmed' => 'Confirmed', 'closed' => 'Closed', 'spam' => 'Spam'];

    public static function getPages(): array
    {
        return ['index' => Pages\ManageLead::route('/')];
    }
}
