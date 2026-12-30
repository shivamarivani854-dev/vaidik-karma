<?php

namespace App\Filament\Admin\Pages;

use App\Domain\Identity\Staff;
use App\Domain\Orders\OrderStatus as S;
use App\Models\OrderItem;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

/** What to buy fresh at the mandi, added up from open orders. */
class BuyingList extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Daily work';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = 5;

    protected static ?string $title = 'Fresh buying list';

    protected string $view = 'filament.buying-list';

    public string $date;

    public static function canAccess(): bool
    {
        return Staff::can(auth('admin')->user(), 'stock');
    }

    public function mount(): void
    {
        $now = now('Asia/Kolkata');
        $this->date = ($now->hour >= 12 ? $now->addDay() : $now)->toDateString();
    }

    public function rows(): Collection
    {
        return OrderItem::query()->where('is_perishable', true)->where('status', '!=', 'removed')
            ->whereHas('order', fn ($q) => $q->where('slot_date', $this->date)->whereIn('status', [S::Placed, S::Confirmed, S::Packing]))
            ->with('order:id,slot_starts_at')->get()->groupBy(fn ($i) => $i->name_en.'|'.$i->label_en)
            ->map(fn ($g) => ['name' => $g[0]->name_en, 'name_hi' => $g[0]->name_hi, 'size' => $g[0]->label_en, 'qty' => $g->sum('qty'), 'orders' => $g->pluck('order_id')->unique()->count(), 'first' => $g->min(fn ($i) => $i->order->slot_starts_at)->timezone('Asia/Kolkata')->format('g A')])
            ->sortBy('name')->values();
    }
}
