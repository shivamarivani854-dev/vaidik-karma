<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Pandits\Pandits;
use App\Domain\Points\Points;
use App\Domain\Shared\Audit;
use App\Domain\Shared\Money;
use App\Filament\Support\StaffResource;
use App\Models\OrderAttribution;
use App\Models\Pandit;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class PanditResource extends StaffResource
{
    protected static ?string $model = Pandit::class;

    protected static string $area = 'pandits';

    protected static string|\UnitEnum|null $navigationGroup = 'Pandits';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 1;

    private const STATUSES = ['applied' => 'Applied', 'under_review' => 'Under review', 'verified' => 'Verified', 'suspended' => 'Suspended', 'rejected' => 'Rejected'];

    public static function getNavigationBadge(): ?string
    {
        return (string) (Pandit::where('status', 'under_review')->count() ?: '') ?: null;
    }

    private static function flagged(Pandit $p)
    {
        return OrderAttribution::where('pandit_id', $p->id)->whereNotNull('flags')->with('order');
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'wallet')->withCount('attributions'))->defaultSort('id', 'desc')->columns([
            TextColumn::make('display_name')->label('Name')->searchable()->state(fn (Pandit $r) => $r->title.' '.$r->display_name)->description(fn (Pandit $r) => $r->area),
            TextColumn::make('user.phone')->label('Phone')->searchable(),
            TextColumn::make('code')->searchable()->copyable(),
            TextColumn::make('tier')->badge()->color(fn ($state) => ['gold' => 'warning', 'platinum' => 'info'][$state] ?? 'gray')->formatStateUsing(fn ($state) => ucfirst($state)),
            TextColumn::make('attributions_count')->label('Orders')->alignEnd()->sortable(),
            TextColumn::make('wallet.available')->label('Points ready')->alignEnd()->default(0),
            TextColumn::make('wallet.pending')->label('Pending')->alignEnd()->default(0),
            TextColumn::make('wallet.held')->label('Held')->alignEnd()->default(0),
            TextColumn::make('status')->badge()->color(fn ($state) => ['verified' => 'success', 'under_review' => 'warning', 'suspended' => 'danger', 'rejected' => 'danger'][$state] ?? 'gray')->formatStateUsing(fn ($state) => self::STATUSES[$state]),
        ])->filters([
            SelectFilter::make('status')->options(self::STATUSES),
            Filter::make('flagged')->label('Has flagged orders')->query(fn (Builder $query) => $query->whereHas('attributions', fn ($q) => $q->whereNotNull('flags'))),
        ])->recordActions([
            Action::make('review')->label('Open')->modalWidth('3xl')->modalSubmitAction(false)->modalCancelActionLabel('Close')->modalHeading(fn (Pandit $record) => $record->title.' '.$record->display_name)
                ->schema(fn (Pandit $record) => [
                    Grid::make(3)->schema([
                        TextEntry::make('phone')->state($record->user->phone), TextEntry::make('experience')->state($record->experience_years.' years'), TextEntry::make('languages')->state(implode(', ', $record->languages ?? [])),
                        TextEntry::make('pujas')->state($record->pujas->pluck('name_en')->implode(', '))->columnSpan(2), TextEntry::make('zones')->label('Areas')->state($record->zones->pluck('name_en')->implode(', ')),
                        TextEntry::make('delivered')->label('Delivered orders, last 90 days')->state(Pandits::referredIn90Days($record)),
                        TextEntry::make('benefit')->label('Points spent this tax year')->state(Money::format(Points::benefitThisYear($record))), TextEntry::make('reason')->label('Status note')->state($record->status_reason)->placeholder('–'),
                    ]),
                    TextEntry::make('docs')->label('Documents')->state($record->kycDocuments->map(fn ($d) => str_replace('_', ' ', ucfirst($d->doc_type)).' ('.$d->status.')')->implode(', '))->placeholder('None uploaded'),
                    View::make('filament.photos')->viewData(['urls' => self::may(true) ? $record->kycDocuments->map(fn ($d) => Storage::disk('local')->temporaryUrl($d->file_path, now()->addMinutes(10)))->all() : []]),
                ]),
            ActionGroup::make([
                Action::make('verify')->color('success')->requiresConfirmation()->modalDescription('Confirm you have called this Pandit and checked references. Held points will be released.')->visible(fn (Pandit $record) => $record->status !== 'verified' && self::may(true))
                    ->action(fn (Pandit $record) => self::attempt(fn () => Pandits::verify($record, auth('admin')->user()), 'Pandit verified')),
                Action::make('flags')->label('Review flagged orders')->visible(fn (Pandit $record) => self::flagged($record)->exists() && self::may(true))
                    ->modalDescription(fn (Pandit $record) => 'Orders to the Pandit\'s own address or device: '.self::flagged($record)->get()->map(fn ($a) => $a->order->public_no.' ('.$a->points.' points)')->implode(', ').'. Clear them only if they are genuine customers.')
                    ->schema([TextInput::make('reason')->label('Why these are genuine')->required()])->modalSubmitActionLabel('Clear and release points')
                    ->action(function (Pandit $record, array $data) {
                        $rows = self::flagged($record)->get();
                        OrderAttribution::whereIn('id', $rows->pluck('id'))->update(['flags' => null]);
                        Audit::log('pandit.flags_cleared', $record, ['orders' => $rows->pluck('order.public_no')->all()], null, $data['reason']);
                        if ($record->isVerified()) {
                            Points::unhold($record);
                        }
                    }),
                Action::make('tier')->label('Change tier')->visible(fn () => self::may(true))->fillForm(fn (Pandit $record) => $record->only('tier'))
                    ->schema([Select::make('tier')->options(['silver' => 'Silver', 'gold' => 'Gold', 'platinum' => 'Platinum'])->required(), TextInput::make('reason')->required()])
                    ->action(function (Pandit $record, array $data) {
                        Audit::log('pandit.tier', $record, ['tier' => $record->tier], ['tier' => $data['tier']], $data['reason']);
                        $record->update(['tier' => $data['tier']]);
                    }),
                Action::make('stop')->label('Suspend or reject')->color('danger')->visible(fn (Pandit $record) => ! in_array($record->status, ['suspended', 'rejected'], true) && self::may(true))
                    ->schema([Select::make('status')->options(['suspended' => 'Suspend', 'rejected' => 'Reject application'])->required(), TextInput::make('reason')->label('Reason (the Pandit sees this)')->required()])
                    ->action(fn (Pandit $record, array $data) => self::attempt(fn () => Pandits::stop($record, $data['status'], $data['reason'], auth('admin')->user()), 'Pandit updated')),
            ]),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPandits::route('/')];
    }
}
