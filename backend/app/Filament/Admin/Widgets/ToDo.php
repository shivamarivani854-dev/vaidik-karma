<?php

namespace App\Filament\Admin\Widgets;

use App\Domain\Identity\Staff;
use App\Domain\Orders\OrderStatus as S;
use App\Filament\Admin\Pages\Packing;
use App\Filament\Admin\Resources\DispatchResource;
use App\Filament\Admin\Resources\LeadResource;
use App\Filament\Admin\Resources\OrderResource;
use App\Filament\Admin\Resources\Pages\ListOrders;
use App\Filament\Admin\Resources\PanditResource;
use App\Filament\Admin\Resources\PointAdjustmentResource;
use App\Filament\Admin\Resources\QuoteDeskResource;
use App\Filament\Admin\Resources\RefundResource;
use App\Filament\Admin\Resources\StockResource;
use App\Filament\Admin\Resources\TicketResource;
use App\Models\Delivery;
use App\Models\Lead;
use App\Models\ListUpload;
use App\Models\Order;
use App\Models\Pandit;
use App\Models\PointAdjustment;
use App\Models\Refund;
use App\Models\StockLevel;
use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** The first thing staff see: what is waiting for them, each one a link to where it gets done. */
class ToDo extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'To do now';

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $me = auth('admin')->user();
        $may = fn (string $area, bool $edit = true) => Staff::can($me, $area, $edit);
        $out = [];
        $add = function (string $label, int $count, string $url, string $note, bool $urgent = false) use (&$out) {
            if ($count > 0) {
                $out[] = [$urgent, Stat::make($label, $count)->description($note)->descriptionIcon('heroicon-m-arrow-right', 'after')->color($urgent ? 'danger' : 'primary')->url($url)];
            }
        };

        if ($may('orders')) {
            $risk = ListOrders::late(Order::query())->count();
            $add('May miss their time', $risk, OrderResource::getUrl('index', ['tab' => 'late']), 'See these orders first', true);
            if ($may('cancel_order')) {
                $add('Orders to confirm', Order::where('status', S::Placed)->count(), OrderResource::getUrl('index', ['tab' => 'new']), 'Confirm orders');
            }
            $add('Orders to pack', Order::whereIn('status', [S::Confirmed, S::Packing])->count(), Packing::getUrl(), 'Open packing');
        }
        if ($may('quotes')) {
            $late = ListUpload::whereIn('status', ['submitted', 'in_review'])->where('sla_due_at', '<', now())->count();
            $add('Lists to price', ListUpload::whereIn('status', ['submitted', 'in_review'])->count(), QuoteDeskResource::getUrl(), $late ? "{$late} past the promised time" : 'Open the quote desk', $late > 0);
        }
        if ($may('deliveries')) {
            $add('Need a rider', Delivery::where('status', 'unassigned')->whereHas('order', fn ($q) => $q->whereIn('status', [S::Confirmed, S::Packing, S::Packed]))->count(), DispatchResource::getUrl(), 'Assign riders');
        }
        if ($may('cancel_order')) {
            $add('Order problems', Order::whereIn('status', [S::DeliveryFailed, S::IssueReported])->count(), OrderResource::getUrl('index', ['tab' => 'problem']), 'Solve problems', true);
        }
        if ($may('leads')) {
            $q = Lead::where('status', 'new')->when($me->hasRole('jyotish_handler'), fn ($q) => $q->where('assigned_to', $me->id));
            $late = (clone $q)->where('sla_due_at', '<', now())->count();
            $add('People to call', $q->count(), LeadResource::getUrl(), $late ? "{$late} overdue" : 'Open requests', $late > 0);
        }
        if ($may('tickets')) {
            $add('Messages to answer', Ticket::where('status', 'open')->count(), TicketResource::getUrl(), 'Open tickets');
        }
        if ($may('pandits')) {
            $add('Pandits to verify', Pandit::where('status', 'under_review')->count(), PanditResource::getUrl(), 'Check documents');
        }
        if ($may('approve_refunds')) {
            $add('Refunds to approve', Refund::where('status', 'needs_approval')->count(), RefundResource::getUrl(), 'Open refunds');
            $add('Refunds that failed', Refund::where('status', 'failed')->count(), RefundResource::getUrl(), 'Try again', true);
        }
        if ($may('approve_points')) {
            $add('Points to approve', PointAdjustment::where('status', 'requested')->count(), PointAdjustmentResource::getUrl(), 'Open adjustments');
        }
        if ($may('stock')) {
            $add('Items running low', StockLevel::where('availability_mode', 'stocked')->whereRaw('on_hand - reserved <= reorder_level')->count(), StockResource::getUrl(), 'See stock');
        }

        // Urgent things first, otherwise in the order the work flows.
        usort($out, fn ($a, $b) => $b[0] <=> $a[0]);

        return array_column($out, 1) ?: [Stat::make('Nothing is waiting', 'All done')->description('New work shows up here by itself')->color('success')];
    }
}
