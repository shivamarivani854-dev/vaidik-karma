<?php

namespace App\Filament\Admin\Pages;

use App\Domain\Identity\Staff;
use App\Domain\Points\Points;
use App\Domain\Pricing\PriceCalculator;
use App\Models\Invoice;
use App\Models\Pandit;
use App\Models\PointWallet;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    protected static string|\UnitEnum|null $navigationGroup = 'Money';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.reports';

    public string $from;

    public string $to;

    public static function canAccess(): bool
    {
        return Staff::can(auth('admin')->user(), 'reports');
    }

    public function mount(): void
    {
        $this->from = now('Asia/Kolkata')->startOfMonth()->toDateString();
        $this->to = now('Asia/Kolkata')->toDateString();
    }

    private function range(): array
    {
        return [Carbon::parse($this->from, 'Asia/Kolkata')->startOfDay()->utc(), Carbon::parse($this->to, 'Asia/Kolkata')->endOfDay()->utc()];
    }

    public function liability(): array
    {
        return ['available' => (int) PointWallet::where('available', '>', 0)->sum('available'), 'pending' => (int) PointWallet::sum('pending'), 'held' => (int) PointWallet::sum('held')];
    }

    private function csv(string $name, array $head, iterable $rows): StreamedResponse
    {
        abort_unless(self::canAccess(), 403);

        return response()->streamDownload(function () use ($head, $rows) {
            $f = fopen('php://output', 'w');
            fwrite($f, "\xEF\xBB\xBF"); // so Excel shows Hindi correctly
            fputcsv($f, $head, escape: '');
            foreach ($rows as $r) {
                // A cell that starts like a formula is made plain text.
                fputcsv($f, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $r), escape: '');
            }
            fclose($f);
        }, "{$name}-{$this->from}-to-{$this->to}.csv");
    }

    public function gst(): StreamedResponse
    {
        $rows = (function () {
            foreach (Invoice::whereBetween('created_at', $this->range())->with('order.items')->orderBy('id')->cursor() as $inv) {
                $date = $inv->created_at->timezone('Asia/Kolkata')->format('Y-m-d');
                if ($inv->type === 'credit_note') {
                    yield [$inv->number, $date, 'Credit note', $inv->order->public_no, '', '', '', '', '', number_format(-$inv->amount_paise / 100, 2, '.', '')];

                    continue;
                }
                foreach ($inv->order->items->where('status', '!=', 'removed') as $i) {
                    $tax = PriceCalculator::taxInside($i->line_total_paise, $i->gst_rate_bp);
                    yield [$inv->number, $date, 'Invoice', $inv->order->public_no, $i->name_en, $i->hsn_code, $i->gst_rate_bp / 100, number_format(($i->line_total_paise - $tax) / 100, 2, '.', ''), number_format($tax / 100, 2, '.', ''), number_format($i->line_total_paise / 100, 2, '.', '')];
                }
            }
        })();

        return $this->csv('gst-sales', ['Number', 'Date', 'Type', 'Order', 'Item', 'HSN', 'GST %', 'Taxable', 'GST', 'Total'], $rows);
    }

    public function panditReport(): StreamedResponse
    {
        $rows = Pandit::with('user', 'wallet')->get()->map(function (Pandit $p) {
            $a = $p->attributions()->whereHas('order', fn ($q) => $q->whereBetween('placed_at', $this->range())->whereNotIn('status', ['cancelled', 'refunded']))->with('order')->get();

            return [$p->title.' '.$p->display_name, $p->code, $p->area, ucfirst($p->tier), ucfirst($p->status), $a->count(), number_format($a->sum(fn ($x) => $x->order->subtotal_paise - $x->order->discount_paise) / 100, 2, '.', ''), (int) $a->sum('points'), (int) ($p->wallet?->available ?? 0), (int) ($p->wallet?->pending ?? 0), Points::benefitThisYear($p) / 100];
        });

        return $this->csv('pandits', ['Pandit', 'Code', 'Area', 'Tier', 'Status', 'Orders', 'Order value', 'Points earned', 'Points ready', 'Points pending', 'Spent this tax year (₹)'], $rows);
    }
}
