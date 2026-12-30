<?php

namespace App\Filament\Admin\Resources\Relations;

use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Filament\Admin\Resources\OrderResource;
use App\Filament\Support\Field;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderItems extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Items to pack';

    public function isReadOnly(): bool
    {
        return false;
    }

    private function canChange(OrderItem $i): bool
    {
        return $i->status !== 'removed' && in_array($i->order->status, [S::Placed, S::Confirmed, S::Packing], true) && OrderResource::may(true);
    }

    public function table(Table $table): Table
    {
        return $table->paginated(false)->defaultSort('is_food')->columns([
            TextColumn::make('name_en')->label('Item')->description(fn (OrderItem $r) => $r->name_hi),
            TextColumn::make('label_en')->label('Size')->placeholder('Special item'),
            TextColumn::make('qty')->label('Quantity')->alignEnd()->weight('bold')->size('lg'),
            IconColumn::make('is_perishable')->label('Fresh')->boolean()->falseColor('gray'),
            IconColumn::make('is_food')->label('Food (pack apart)')->boolean()->falseColor('gray'),
            Field::money('line_total_paise')->label('Amount'),
            TextColumn::make('status')->badge()->color(fn ($state) => ['removed' => 'danger', 'substituted' => 'warning'][$state] ?? 'success')->formatStateUsing(fn ($state) => ['ok' => 'As ordered', 'removed' => 'Removed', 'substituted' => 'Replaced'][$state]),
        ])->recordActions([
            Action::make('swap')->label('Replace')->visible(fn (OrderItem $record) => $this->canChange($record))
                ->schema([Field::variant()->label('Pack this instead')->helperText('Must cost the same or less. The difference is refunded.')->required()])
                ->action(fn (OrderItem $record, array $data) => OrderResource::attempt(fn () => OrderFlow::substituteItem($record, ProductVariant::findOrFail($data['variant_id']), auth('admin')->user()), 'Item replaced. The customer has been told.')),
            Action::make('remove')->label('Not available')->color('danger')->visible(fn (OrderItem $record) => $this->canChange($record))
                ->schema([TextInput::make('reason')->default('Out of stock')->required()])
                ->action(fn (OrderItem $record, array $data) => OrderResource::attempt(fn () => OrderFlow::removeItem($record, $data['reason'], auth('admin')->user()), 'Item removed. The customer has been told.')),
        ]);
    }
}
