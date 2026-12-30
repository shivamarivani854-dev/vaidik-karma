<?php

namespace App\Filament\Admin\Resources\Relations;

use App\Domain\Orders\OrderFlow;
use App\Domain\Shared\Money;
use App\Filament\Admin\Resources\OrderResource;
use App\Filament\Support\Field;
use App\Models\OrderIssue;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\View;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class OrderIssues extends RelationManager
{
    protected static string $relationship = 'issues';

    protected static ?string $title = 'Problems reported';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table->paginated(false)->emptyStateHeading('No problems reported')->columns([
            TextColumn::make('created_at')->label('When')->dateTime('d M, g:i A', 'Asia/Kolkata'),
            TextColumn::make('type')->badge()->formatStateUsing(fn ($state) => ucfirst($state)),
            TextColumn::make('note')->wrap()->placeholder('–'),
            TextColumn::make('status')->badge()->color(fn ($state) => $state === 'open' ? 'danger' : 'success')->formatStateUsing(fn ($state) => ucfirst($state)),
            TextColumn::make('amount_paise')->label('Given back')->formatStateUsing(fn ($state) => Money::format((int) $state)),
        ])->recordActions([
            Action::make('photos')->visible(fn (OrderIssue $record) => ! empty($record->photos))->modalSubmitAction(false)
                ->schema(fn (OrderIssue $record) => [View::make('filament.photos')->viewData(['urls' => array_map(fn ($f) => Storage::disk('local')->temporaryUrl($f, now()->addMinutes(10)), $record->photos)])]),
            Action::make('resolve')->visible(fn (OrderIssue $record) => $record->status === 'open' && OrderResource::may(true, 'refunds'))
                ->schema([
                    Select::make('resolution')->options(['replaced' => 'Replaced', 'refunded' => 'Refunded', 'explained' => 'Explained, nothing owed'])->required(),
                    Field::rupees('amount')->label('Amount to give back')->default(0)->required(),
                ])
                ->action(fn (OrderIssue $record, array $data) => OrderResource::attempt(fn () => OrderFlow::resolveIssue($record, $data['resolution'], (int) $data['amount'], auth('admin')->user()), 'Problem resolved')),
        ]);
    }
}
