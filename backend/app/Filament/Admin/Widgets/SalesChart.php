<?php

namespace App\Filament\Admin\Widgets;

use App\Domain\Identity\Staff;
use App\Domain\Orders\OrderStatus as S;
use App\Models\Order;
use Filament\Widgets\ChartWidget;

class SalesChart extends ChartWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return Staff::can(auth('admin')->user(), 'reports');
    }

    protected ?string $heading = 'Orders in the last 30 days';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $from = now('Asia/Kolkata')->subDays(29)->startOfDay();
        $orders = Order::where('placed_at', '>=', $from->copy()->utc())->whereNotIn('status', [S::Cancelled, S::Refunded])->withExists('attribution')->get(['id', 'placed_at']);
        $days = collect(range(0, 29))->map(fn ($n) => $from->copy()->addDays($n)->format('d M'));
        $count = fn (bool $by) => $days->map(fn ($d) => $orders->where('attribution_exists', $by)->filter(fn ($o) => $o->placed_at->timezone('Asia/Kolkata')->format('d M') === $d)->count())->all();

        return ['labels' => $days->all(), 'datasets' => [
            ['label' => 'Through a Pandit', 'data' => $count(true), 'backgroundColor' => '#0E4A38', 'borderColor' => '#0E4A38'],
            ['label' => 'Direct', 'data' => $count(false), 'backgroundColor' => '#F4B41A', 'borderColor' => '#F4B41A'],
        ]];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['x' => ['stacked' => true, 'grid' => ['display' => false]], 'y' => ['stacked' => true, 'ticks' => ['precision' => 0]]]];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
