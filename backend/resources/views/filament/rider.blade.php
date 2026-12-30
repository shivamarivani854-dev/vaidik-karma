@php use App\Domain\Shared\Money; use App\Domain\Orders\OrderStatus as S; @endphp
<x-filament-panels::page>
    @php($list = $this->deliveries())
    <p style="font-size:16px">{{ $list->count() }} to deliver. Cash with you: <strong>{{ Money::format($this->cashInHand()) }}</strong></p>
    @forelse ($list as $d)
        @php($o = $d->order) @php($a = $o->address_snapshot)
        <x-filament::section wire:key="d{{ $d->id }}">
            <div style="display:grid;gap:12px;font-size:16px;line-height:1.5">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <strong style="font-size:20px">{{ $o->slotLabel() }}</strong><span>{{ $o->public_no }}</span>
                </div>
                @if ($o->puja_at)<div style="color:#B5162F;font-weight:600">{{ $o->puja?->name_en }} starts {{ $o->puja_at->timezone('Asia/Kolkata')->format('d M, g:i A') }}</div>@endif
                <div><strong>{{ $a['contact_name'] }}</strong><br>{{ $a['house'] }}, {{ $a['street_area'] }}<br>{{ $a['landmark'] }}, {{ $a['pincode'] }}</div>
                <div style="font-weight:700;font-size:18px">{{ $o->isCod() ? 'Collect '.Money::format($o->total_paise) : 'Already paid' }}</div>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <x-filament::button tag="a" color="gray" size="lg" href="tel:{{ $a['contact_phone'] }}">Call</x-filament::button>
                    <x-filament::button tag="a" color="gray" size="lg" target="_blank" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode(($a['lat'] ?? null) ? $a['lat'].','.$a['lng'] : $a['street_area'].', '.$a['landmark'].', '.$a['city'].' '.$a['pincode']) }}">Directions</x-filament::button>
                </div>
                @if ($o->status === S::Packed)
                    {{ ($this->startAction)(['id' => $d->id]) }}
                @elseif ($o->status === S::OutForDelivery)
                    {{ ($this->deliverAction)(['id' => $d->id]) }}
                    {{ ($this->failAction)(['id' => $d->id]) }}
                @else
                    <span style="color:#4C5C55">Still being packed</span>
                @endif
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>No deliveries assigned to you right now.</x-filament::section>
    @endforelse
    <x-filament-actions::modals />
</x-filament-panels::page>
