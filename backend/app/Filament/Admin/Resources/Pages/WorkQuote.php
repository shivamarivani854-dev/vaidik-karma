<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Domain\Quotes\ListReader;
use App\Domain\Quotes\Quotes;
use App\Domain\Shared\Money;
use App\Filament\Admin\Resources\QuoteDeskResource;
use App\Filament\Support\Field;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The photo on the left, the priced list on the right. */
class WorkQuote extends Page
{
    use InteractsWithRecord;

    protected static string $resource = QuoteDeskResource::class;

    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(QuoteDeskResource::may(), 403);
        if ($this->record->status === 'submitted' && QuoteDeskResource::may(true)) {
            $this->record->update(['status' => 'in_review', 'assigned_to' => auth('admin')->id()]);
        }
        $items = $this->record->liveQuote()?->items->map(fn ($i) => [...$i->only(['raw_text', 'variant_id', 'qty', 'availability', 'note']), 'unit_price_paise' => $i->unit_price_paise])->all();
        $this->form->fill(['items' => $items ?: [['qty' => 1, 'availability' => 'available']], 'note' => null]);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Quote for '.($this->record->user->name ?? $this->record->user->phone);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Grid::make(['lg' => 3])->schema([
                Section::make('The list')->columnSpan(['lg' => 1])->extraAttributes(['class' => 'vk-stay'])->schema([
                    TextEntry::make('puja')->state(($this->record->puja?->name_en ?? 'Not given').($this->record->puja_at ? ', '.$this->record->puja_at->timezone('Asia/Kolkata')->format('d M, g:i A') : '')),
                    TextEntry::make('pandit')->state($this->record->pandit?->display_name)->placeholder('None'),
                    TextEntry::make('customer_note')->label('Customer note')->state($this->record->note)->placeholder('–'),
                    View::make('filament.photos')->viewData(['urls' => array_map(fn ($f) => Storage::disk('local')->temporaryUrl($f, now()->addHour()), $this->record->files)]),
                ]),
                Section::make('The quote')->columnSpan(['lg' => 2])->schema([
                    Textarea::make('typed')->label('Type the list, one item on each line')->placeholder("रोली 100 ग्राम\nघी आधा किलो\nsupari 11")->rows(4)->dehydrated(false)
                        ->helperText('Hindi, English or Hinglish. The items, sizes and prices are filled in for you to check.')
                        ->belowContent([
                            Action::make('read')->label('Fill in the items')->button()->action(function (Get $get, Set $set) {
                                $lines = ListReader::read((string) $get('typed'));
                                if ($lines) {
                                    $this->addLines($lines, $get, $set);
                                    $set('typed', null);
                                }
                            }),
                            Action::make('kit')->label('Start from the '.($this->record->puja?->name_en ?? '').' kit')->button()->color('gray')->visible(fn () => (bool) $this->record->puja?->defaultKit)
                                ->action(fn (Get $get, Set $set) => $this->addLines($this->kitLines(), $get, $set)),
                        ]),
                    Repeater::make('items')->hiddenLabel()->addActionLabel('Add a line')->reorderable(false)->compact()
                        ->table([
                            TableColumn::make('On the list')->width('22%'), TableColumn::make('Catalog item')->width('34%'), TableColumn::make('Qty')->width('9%'),
                            TableColumn::make('Price ₹')->width('14%'), TableColumn::make('Availability')->width('21%'),
                        ])
                        ->schema([
                            TextInput::make('raw_text')->label('As written on the list')->requiredWithout('variant_id')->validationMessages(['required_without' => 'Type what the list says, or pick a catalog item.']),
                            Field::variant()->label('Catalog item')->live()->placeholder('Special item')
                                ->getOptionLabelUsing(fn ($value) => ($v = ProductVariant::with('product')->find($value)) ? "{$v->product->name_hi}, {$v->label_hi}" : null)
                                ->afterStateUpdated(fn ($state, Set $set) => $set('unit_price_paise', ($v = ProductVariant::find($state)) ? $v->price_paise / 100 : null)),
                            TextInput::make('qty')->label('Quantity')->numeric()->integer()->minValue(1)->default(1)->required()->live(onBlur: true),
                            Field::rupees('unit_price_paise')->label('Price each')->prefix(null)->live(onBlur: true)->requiredUnless('availability', 'unavailable')->validationMessages(['required_unless' => 'Add a price.']),
                            Select::make('availability')->options(['available' => 'Available', 'substitute' => 'Similar item', 'unavailable' => 'Not available'])->default('available')->required()->selectablePlaceholder(false)->live(),
                        ]),
                    TextEntry::make('total')->label('Total before Pandit discount and delivery')->size('lg')->weight('bold')
                        ->state(fn (Get $get) => Money::format((int) round(100 * collect($get('items'))->where('availability', '!=', 'unavailable')->sum(fn ($i) => (float) ($i['qty'] ?? 0) * (float) ($i['unit_price_paise'] ?? 0))))),
                    TextInput::make('note')->label('Message to the customer')->maxLength(300),
                ]),
            ]),
        ]);
    }

    /** Adds lines under the ones already there, and drops the empty first row. */
    private function addLines(array $lines, Get $get, Set $set): void
    {
        $now = array_filter($get('items') ?? [], fn ($i) => filled($i['raw_text'] ?? null) || filled($i['variant_id'] ?? null));
        foreach ($lines as $l) {
            $l['unit_price_paise'] = $l['unit_price_paise'] === null ? null : $l['unit_price_paise'] / 100;
            $now[(string) Str::uuid()] = $l;
        }
        $set('items', $now);
    }

    private function kitLines(): array
    {
        return $this->record->puja->defaultKit->items()->where('is_optional', false)->with('variant.product', 'variant.stock')->get()
            ->map(fn ($i) => ['raw_text' => null, 'variant_id' => $i->variant_id, 'qty' => $i->default_qty, 'unit_price_paise' => $i->variant->price_paise, 'availability' => $i->variant->sellable() ? 'available' : 'unavailable', 'note' => null])->all();
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('send')->footer([
                Actions::make([
                    Action::make('send')->label('Send quote')->submit('send')->visible(QuoteDeskResource::may(true) && ! in_array($this->record->status, ['accepted'], true)),
                    Action::make('again')->label('Ask for a new photo')->color('gray')->visible(QuoteDeskResource::may(true) && in_array($this->record->status, ['in_review', 'submitted'], true))
                        ->schema([TextInput::make('reason')->default('The photo is not clear. Please take it again in good light.')->required()->maxLength(200)])
                        ->action(function (array $data) {
                            Quotes::askAgain($this->record, $data['reason']);
                            $this->redirect(QuoteDeskResource::getUrl());
                        }),
                ]),
            ]),
        ]);
    }

    public function send(): void
    {
        $data = $this->form->getState();
        if (QuoteDeskResource::attempt(fn () => Quotes::send($this->record, $data['items'], $data['note'] ?? null), 'Quote sent')) {
            $this->redirect(QuoteDeskResource::getUrl());
        }
    }
}
