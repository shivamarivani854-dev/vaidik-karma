@php use App\Domain\Shared\Money; use App\Domain\Orders\OrderStatus as S; @endphp
<x-filament-panels::page>
    @php($list = $this->deliveries())
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;font-size:17px"><span>{{ $this->say($list->count().' to deliver.', $list->count().' डिलीवरी बाकी।') }} {{ $this->say('Cash with you:', 'आपके पास नकद:') }} <strong>{{ Money::format($this->cashInHand()) }}</strong></span><x-filament::button color="gray" wire:click="switchLanguage">{{ $this->lang() === 'hi' ? 'English' : 'हिंदी' }}</x-filament::button></div>
    @forelse ($list as $d)
        @php($o = $d->order) @php($a = $o->address_snapshot)
        <x-filament::section wire:key="d{{ $d->id }}">
            <div style="display:grid;gap:12px;font-size:16px;line-height:1.5">
                <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
                    <strong style="font-size:20px">{{ $o->slotLabel() }}</strong><span>{{ $o->public_no }}</span>
                </div>
                @if ($o->puja_at)<div style="color:#B5162F;font-weight:600">{{ $this->say($o->puja?->name_en.' starts', $o->puja?->name_hi.' का समय') }} {{ $o->puja_at->timezone('Asia/Kolkata')->format('d M, g:i A') }}</div>@endif
                <div><strong>{{ $a['contact_name'] }}</strong><br>{{ $a['house'] }}, {{ $a['street_area'] }}<br>{{ $a['landmark'] }}, {{ $a['pincode'] }}</div>
                <div style="font-weight:700;font-size:18px">{{ $o->isCod() ? $this->say('Collect ', 'पैसे लेने हैं: ').Money::format($o->total_paise) : $this->say('Already paid', 'भुगतान हो चुका है') }}</div>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <x-filament::button tag="a" color="gray" size="lg" href="tel:{{ $a['contact_phone'] }}">{{ $this->say('Call', 'फोन करें') }}</x-filament::button>
                    <x-filament::button tag="a" color="gray" size="lg" target="_blank" href="https://www.google.com/maps/dir/?api=1&destination={{ urlencode(($a['lat'] ?? null) ? $a['lat'].','.$a['lng'] : $a['street_area'].', '.$a['landmark'].', '.$a['city'].' '.$a['pincode']) }}">{{ $this->say('Directions', 'रास्ता देखें') }}</x-filament::button>
                </div>
                @if ($o->status === S::Packed)
                    {{ ($this->startAction)(['id' => $d->id]) }}
                @elseif ($o->status === S::OutForDelivery)
                    {{ ($this->deliverAction)(['id' => $d->id]) }}
                    {{ ($this->failAction)(['id' => $d->id]) }}
                @else
                    <span style="color:#4C5C55">{{ $this->say('Still being packed', 'अभी पैक हो रहा है') }}</span>
                @endif
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>{{ $this->say('No deliveries assigned to you right now.', 'अभी आपके लिए कोई डिलीवरी नहीं है।') }}</x-filament::section>
    @endforelse
    <x-filament-actions::modals />
</x-filament-panels::page>
