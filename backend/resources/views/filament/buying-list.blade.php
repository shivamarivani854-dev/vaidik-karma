<x-filament-panels::page>
    <x-filament::section>
        <label style="display:flex;gap:12px;align-items:center">Delivery date <x-filament::input.wrapper><x-filament::input type="date" wire:model.live="date" /></x-filament::input.wrapper></label>
        @php($rows = $this->rows())
        @if ($rows->isEmpty())
            <p style="margin-top:20px">No fresh items are needed for this date yet.</p>
        @else
            <table style="width:100%;margin-top:20px;border-collapse:collapse">
                <thead><tr style="text-align:left;border-bottom:2px solid #0E4A38"><th style="padding:8px">Item</th><th>Size</th><th style="text-align:right">Buy</th><th style="text-align:right">Orders</th><th style="text-align:right;padding-right:8px">First slot</th></tr></thead>
                @foreach ($rows as $r)
                    <tr style="border-bottom:1px solid #D5DFD9"><td style="padding:8px">{{ $r['name'] }}<br><span style="color:#4C5C55">{{ $r['name_hi'] }}</span></td><td>{{ $r['size'] }}</td><td style="text-align:right;font-weight:700;font-size:18px">{{ $r['qty'] }}</td><td style="text-align:right">{{ $r['orders'] }}</td><td style="text-align:right;padding-right:8px">{{ $r['first'] }}</td></tr>
                @endforeach
            </table>
            <x-filament::button color="gray" onclick="window.print()" style="margin-top:16px">Print</x-filament::button>
        @endif
    </x-filament::section>
</x-filament-panels::page>
