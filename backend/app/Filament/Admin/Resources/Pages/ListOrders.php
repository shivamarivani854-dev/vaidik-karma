<?php

namespace App\Filament\Admin\Resources\Pages;

use App\Domain\Orders\OrderStatus as S;
use App\Filament\Admin\Resources\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    public const TABS = [
        'new' => ['To confirm', [S::Placed]],
        'pack' => ['To pack', [S::Confirmed, S::Packing]],
        'ready' => ['Ready to send', [S::Packed]],
        'way' => ['On the way', [S::OutForDelivery]],
        'problem' => ['Problems', [S::DeliveryFailed, S::IssueReported]],
    ];

    /** Not out for delivery with half an hour or less to go. */
    public static function late(Builder $query): Builder
    {
        return $query->whereIn('status', [S::Placed, S::Confirmed, S::Packing, S::Packed])->where('slot_starts_at', '<=', now()->addMinutes(30));
    }

    /** A search looks through every order, whichever tab is open. */
    private function searching(): bool
    {
        return filled($this->tableSearch);
    }

    public function getTabs(): array
    {
        $tabs = [];
        foreach (self::TABS as $key => [$label, $states]) {
            $count = Order::whereIn('status', $states)->count();
            $tabs[$key] = Tab::make($label)->badge($count ?: null)->badgeColor($key === 'problem' ? 'danger' : 'primary')
                ->modifyQueryUsing(fn (Builder $query) => $this->searching() ? $query : $query->whereIn('status', $states));
        }

        if ($late = self::late(Order::query())->count()) {
            $tabs = ['late' => Tab::make('Running late')->badge($late)->badgeColor('danger')->modifyQueryUsing(fn (Builder $query) => $this->searching() ? $query : self::late($query)), ...$tabs];
        }

        return [...$tabs, 'all' => Tab::make('All')->modifyQueryUsing(fn (Builder $query) => $query->reorder()->orderByDesc('id'))];
    }
}
