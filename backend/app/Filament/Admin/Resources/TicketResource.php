<?php

namespace App\Filament\Admin\Resources;

use App\Domain\Notifications\Notifier;
use App\Filament\Support\StaffResource;
use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\View;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TicketResource extends StaffResource
{
    protected static ?string $model = Ticket::class;

    protected static string $area = 'tickets';

    protected static bool $creatable = false;

    protected static bool $editable = false;

    protected static string|\UnitEnum|null $navigationGroup = 'Customers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Support tickets';

    protected static ?string $modelLabel = 'ticket';

    protected static ?string $pluralModelLabel = 'Support tickets';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('number')->searchable(),
            TextColumn::make('user.name')->label('Customer')->description(fn (Ticket $r) => $r->user->phone),
            TextColumn::make('subject')->wrap(),
            TextColumn::make('category')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
            TextColumn::make('order.public_no')->label('Order')->placeholder('–'),
            TextColumn::make('created_at')->label('Waiting since')->since()->color(fn (Ticket $r) => ! $r->acknowledged_at && $r->created_at->lt(now()->subHours(36)) ? 'danger' : null),
            TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ucfirst(str_replace('_', ' ', $state))),
        ])->defaultSort('id', 'desc')->filters([SelectFilter::make('status')->options(self::STATUSES)])->recordActions([
            Action::make('open')->label('Open and reply')->icon(Heroicon::OutlinedChatBubbleLeft)->modalWidth('2xl')->modalHeading(fn (Ticket $record) => $record->number)
                ->fillForm(fn (Ticket $record) => ['status' => $record->status === 'open' ? 'acknowledged' : $record->status])
                ->schema(fn (Ticket $record) => [
                    View::make('filament.ticket-thread')->viewData(['messages' => $record->messages()->with('admin')->get()]),
                    Textarea::make('reply')->label('Reply to customer')->rows(3),
                    Select::make('status')->options(self::STATUSES)->required(),
                ])
                ->action(function (Ticket $record, array $data) {
                    if (filled($data['reply'] ?? null)) {
                        $record->messages()->create(['author' => 'staff', 'admin_id' => auth('admin')->id(), 'body' => $data['reply']]);
                    }
                    $record->update(['status' => $data['status'], 'assigned_to' => $record->assigned_to ?? auth('admin')->id(), 'acknowledged_at' => $record->acknowledged_at ?? now(), 'resolved_at' => $data['status'] === 'resolved' ? now() : $record->resolved_at]);
                    if (filled($data['reply'] ?? null)) {
                        Notifier::ticketReply($record);
                    }
                })->visible(fn () => self::may(true)),
        ]);
    }

    private const STATUSES = ['open' => 'Open', 'acknowledged' => 'Acknowledged', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'closed' => 'Closed'];

    public static function getPages(): array
    {
        return ['index' => Pages\ManageTicket::route('/')];
    }
}
