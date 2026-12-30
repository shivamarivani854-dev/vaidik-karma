<?php

namespace App\Filament\Admin\Pages;

use App\Domain\Identity\Staff;
use App\Domain\Orders\OrderFlow;
use App\Domain\Orders\OrderStatus as S;
use App\Filament\Support\Field;
use App\Filament\Support\Speaks;
use App\Filament\Support\StaffResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** One order at a time: tick each item as it goes in the box. */
class Packing extends Page
{
    use Speaks;

    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.packing';

    #[Url(as: 'order')]
    public ?int $orderId = null;

    public static function canAccess(): bool
    {
        return Staff::can(auth('admin')->user(), 'orders', true);
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) (Order::whereIn('status', [S::Confirmed, S::Packing])->count() ?: '') ?: null;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->say('Packing', 'पैकिंग');
    }

    public function queue(): Collection
    {
        return Order::whereIn('status', [S::Confirmed, S::Packing])->with('puja', 'zone', 'items', 'packer')->orderBy('slot_starts_at')->get();
    }

    public function order(): ?Order
    {
        return $this->orderId ? Order::whereIn('status', [S::Confirmed, S::Packing])->with('puja', 'zone', 'items', 'packer')->find($this->orderId) : null;
    }

    /** Opening an order claims it, so two people never pack the same one. */
    public function open(int $id): void
    {
        $me = auth('admin')->user();
        $o = Order::whereIn('status', [S::Confirmed, S::Packing])->findOrFail($id);
        if ($o->status === S::Confirmed && StaffResource::attempt(fn () => OrderFlow::move($o, S::Packing, 'admin', $me->id))) {
            $o->update(['packer_id' => $me->id]);
        }
        $this->orderId = $id;
    }

    public function back(): void
    {
        $this->orderId = null;
    }

    /** Only items of the order that is open can be changed. */
    private function item(int $id): OrderItem
    {
        return $this->order()->items()->where('status', '!=', 'removed')->findOrFail($id);
    }

    public function tick(int $id): void
    {
        $i = $this->item($id);
        $i->update(['packed' => ! $i->packed]);
    }

    public function missingAction(): Action
    {
        return Action::make('missing')->label(fn () => $this->say('Not there', 'नहीं है'))->color('gray')->button()
            ->modalHeading(fn (array $arguments) => $this->say('Item not available', 'सामग्री उपलब्ध नहीं').': '.$this->item($arguments['id'])->{'name_'.$this->lang()})
            ->schema([
                Radio::make('what')->hiddenLabel()->options(fn () => ['swap' => $this->say('Pack something similar', 'मिलती-जुलती सामग्री रखें'), 'remove' => $this->say('Leave it out and give the money back', 'हटाएं और पैसे लौटाएं')])->default('swap')->required()->live(),
                Field::variant()->label(fn () => $this->say('Pack this instead', 'इसकी जगह यह रखें'))->helperText(fn () => $this->say('Must cost the same or less.', 'दाम बराबर या कम होना चाहिए।'))->visible(fn (Get $get) => $get('what') === 'swap')->required(),
            ])
            ->modalSubmitActionLabel(fn () => $this->say('Save and tell the customer', 'सहेजें और ग्राहक को बताएं'))
            ->action(function (array $arguments, array $data) {
                $i = $this->item($arguments['id']);
                $me = auth('admin')->user();
                StaffResource::attempt(fn () => $data['what'] === 'swap' ? OrderFlow::substituteItem($i, ProductVariant::findOrFail($data['variant_id']), $me) : OrderFlow::removeItem($i, 'Out of stock', $me), $this->say('The customer has been told', 'ग्राहक को बता दिया गया'));
            });
    }

    public function finish(): void
    {
        $o = $this->order();
        if (! $o || $o->items->where('status', '!=', 'removed')->contains('packed', false)) {
            return;
        }
        if (StaffResource::attempt(fn () => OrderFlow::move($o, S::Packed, 'admin', auth('admin')->id()), $this->say("{$o->public_no} is packed", "{$o->public_no} पैक हो गया"))) {
            $this->orderId = null;
        }
    }
}
