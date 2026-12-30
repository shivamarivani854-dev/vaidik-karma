<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Support\StaffResource;
use App\Models\ListUpload;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class QuoteDeskResource extends StaffResource
{
    protected static ?string $model = ListUpload::class;

    protected static string $area = 'quotes';

    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?string $navigationLabel = 'Quote desk';

    protected static ?string $modelLabel = 'uploaded list';

    protected static ?string $slug = 'quotes';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        return (string) (ListUpload::whereIn('status', ['submitted', 'in_review'])->count() ?: '') ?: null;
    }

    public static function table(Table $table): Table
    {
        return $table->modifyQueryUsing(fn (Builder $query) => $query->with('user', 'puja', 'pandit', 'assignee'))->defaultSort('sla_due_at')->columns([
            TextColumn::make('created_at')->label('Uploaded')->since(),
            TextColumn::make('sla_due_at')->label('Quote by')->dateTime('d M, g:i A', 'Asia/Kolkata')->color(fn (ListUpload $r) => in_array($r->status, ['submitted', 'in_review'], true) && $r->sla_due_at?->lt(now()->addMinutes(10)) ? 'danger' : null),
            TextColumn::make('user.name')->label('Customer')->placeholder('No name yet')->description(fn (ListUpload $r) => $r->user->phone),
            TextColumn::make('puja.name_en')->label('Puja')->placeholder('–')->description(fn (ListUpload $r) => $r->puja_at?->timezone('Asia/Kolkata')->format('d M, g:i A')),
            TextColumn::make('pandit.display_name')->label('Pandit')->placeholder('–'),
            TextColumn::make('assignee.name')->label('With')->placeholder('Nobody'),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->filters([
            Filter::make('waiting')->label('Waiting for a quote')->default()->query(fn (Builder $query) => $query->whereIn('status', ['submitted', 'in_review'])),
        ])->recordActions([
            Action::make('quote')->label('Open')->button()->size('sm')->url(fn (ListUpload $record) => self::getUrl('work', ['record' => $record])),
        ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListQuotes::route('/'), 'work' => Pages\WorkQuote::route('/{record}')];
    }
}
