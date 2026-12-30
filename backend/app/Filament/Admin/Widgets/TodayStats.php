<?php

namespace App\Filament\Admin\Widgets;

use App\Domain\Identity\Staff;
use App\Domain\Orders\OrderStatus as S;
use App\Domain\Shared\Money;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointWallet;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayStats extends StatsOverviewWidget
{
    protected ?string $heading = 'How we are doing';

    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return Staff::can(auth('admin')->user(), 'reports');
    }

    protected function getStats(): array
    {
        $day = now('Asia/Kolkata')->startOfDay()->utc();
        $month = now()->subDays(30);
        $good = fn () => Order::whereNotNull('placed_at')->whereNotIn('status', [S::Cancelled, S::Refunded]);
        $placed = $good()->where('placed_at', '>=', $day);
        $all = $good()->where('placed_at', '>=', $month)->count();
        $referred = $good()->where('placed_at', '>=', $month)->whereHas('attribution')->count();

        return [
            Stat::make('Orders today', (clone $placed)->count())->description(Money::format((int) $placed->sum('total_paise')).' in sales'),
            Stat::make('Orders from Pandits', $all ? round($referred * 100 / $all).'%' : '–')->description('Last 30 days'),
            Stat::make('Active Pandits', Pandit::whereHas('attributions.order', fn ($q) => $q->where('placed_at', '>=', $month))->count())->description('At least one order in 30 days'),
            Stat::make('Points we owe', number_format((int) PointWallet::sum('available') + (int) PointWallet::sum('pending')))->description('Ready and pending, ₹1 each'),
        ];
    }
}
