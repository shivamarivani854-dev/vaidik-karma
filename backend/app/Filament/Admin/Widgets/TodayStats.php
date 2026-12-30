<?php

namespace App\Filament\Admin\Widgets;

use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Money;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointWallet;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $day = now('Asia/Kolkata')->startOfDay()->utc();
        $month = now()->subDays(30);
        $good = fn () => Order::whereNotNull('placed_at')->whereNotIn('status', [S::Cancelled, S::Refunded]);
        $placed = $good()->where('placed_at', '>=', $day);
        $all = $good()->where('placed_at', '>=', $month)->count();
        $referred = $good()->where('placed_at', '>=', $month)->whereHas('attribution')->count();
        $risk = Order::whereIn('status', [S::Placed, S::Confirmed, S::Packing, S::Packed])->where('slot_starts_at', '<=', now()->addMinutes(30))->count();
        $late = ListUpload::whereIn('status', ['submitted', 'in_review'])->where('sla_due_at', '<', now())->count();

        return [
            Stat::make('Orders today', (clone $placed)->count())->description(Money::format((int) $placed->sum('total_paise')).' in sales'),
            Stat::make('At risk of missing their slot', $risk)->description($risk ? 'Not out for delivery yet' : 'Everything is on time')->color($risk ? 'danger' : 'success'),
            Stat::make('Lists waiting for a quote', ListUpload::whereIn('status', ['submitted', 'in_review'])->count())->description($late ? "{$late} past the promised time" : 'None overdue')->color($late ? 'danger' : 'success'),
            Stat::make('Orders from Pandits', $all ? round($referred * 100 / $all).'%' : '–')->description('Last 30 days'),
            Stat::make('Active Pandits', Pandit::whereHas('attributions.order', fn ($q) => $q->where('placed_at', '>=', $month))->count())->description('At least one order in 30 days'),
            Stat::make('Points we owe', number_format((int) PointWallet::sum('available') + (int) PointWallet::sum('pending')))->description('Ready and pending, ₹1 each'),
        ];
    }
}
