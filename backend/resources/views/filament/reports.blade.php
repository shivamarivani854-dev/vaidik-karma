@php($l = $this->liability())
<x-filament-panels::page>
    <x-filament::section heading="Points we owe" description="1 point is worth ₹1 in the app.">
        <div style="display:flex;gap:48px;flex-wrap:wrap">
            @foreach (['available' => 'Ready to spend', 'pending' => 'Waiting for delivery', 'held' => 'Held for review'] as $k => $label)
                <div><div style="font-size:28px;font-weight:700">{{ number_format($l[$k]) }}</div><div style="color:#4C5C55">{{ $label }}</div></div>
            @endforeach
        </div>
    </x-filament::section>
    <x-filament::section heading="Download reports">
        <div style="display:flex;gap:16px;align-items:end;flex-wrap:wrap">
            <label>From <x-filament::input.wrapper><x-filament::input type="date" wire:model="from" /></x-filament::input.wrapper></label>
            <label>To <x-filament::input.wrapper><x-filament::input type="date" wire:model="to" /></x-filament::input.wrapper></label>
            <x-filament::button wire:click="gst">GST sales (CSV)</x-filament::button>
            <x-filament::button wire:click="panditReport" color="gray">Pandit performance (CSV)</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
