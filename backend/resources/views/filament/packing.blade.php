@php
    $o = $this->order();
    $hi = $this->lang() === 'hi';
    $name = fn ($x) => $hi ? $x->name_hi : $x->name_en;
@endphp
<x-filament-panels::page>
    <style>
        .pk-row{display:flex;align-items:center;gap:16px;width:100%;text-align:left;padding:14px 16px;border-bottom:1px solid #D5DFD9;min-height:68px}
        .pk-box{width:32px;height:32px;border:2px solid #7D9087;border-radius:6px;flex:none;display:grid;place-items:center;color:#fff;font-size:20px;line-height:1}
        .pk-on .pk-box{background:#0E4A38;border-color:#0E4A38}.pk-on .pk-name{color:#66756E;text-decoration:line-through}
        .pk-name{font-size:19px;font-weight:600;line-height:1.35}.pk-qty{font-size:22px;font-weight:700;min-width:52px;text-align:right}.pk-sub{color:#4C5C55;font-size:15px}
        .pk-head{padding:10px 16px;background:#F1F6F3;font-weight:600}.pk-row button{text-align:left;min-height:44px}
    </style>
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        @if ($o)<x-filament::button color="gray" size="lg" wire:click="back">{{ $this->say('All orders to pack', 'सभी ऑर्डर') }}</x-filament::button>@else<span class="pk-sub">{{ $this->say('Earliest delivery first', 'सबसे पहले जाने वाला ऊपर') }}</span>@endif
        <x-filament::button color="gray" wire:click="switchLanguage">{{ $hi ? 'English' : 'हिंदी' }}</x-filament::button>
    </div>

    @if ($o)
        @php
            $items = $o->items->where('status', '!=', 'removed');
            $left = $items->where('packed', false)->count();
            $groups = [[$this->say('Puja items', 'पूजा सामग्री'), $items->where('is_food', false)->where('is_perishable', false)], [$this->say('Food: pack in its own bag', 'खाने की चीज़ें: अलग थैली में'), $items->where('is_food', true)->where('is_perishable', false)], [$this->say('Fresh: pack last', 'ताज़ी चीज़ें: सबसे आखिर में'), $items->where('is_perishable', true)]];
        @endphp
        <x-filament::section>
            <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap">
                <div><div style="font-size:22px;font-weight:700">{{ $o->puja ? $name($o->puja) : $this->say('Shop order', 'दुकान से ऑर्डर') }}</div><div class="pk-sub">{{ $o->public_no }}, {{ $o->address_snapshot['contact_name'] }}, {{ $name($o->zone) }}</div></div>
                <div style="text-align:right"><div style="font-size:18px;font-weight:600">{{ $o->slotLabel() }}</div><div class="pk-sub">{{ $left ? $this->say("{$left} of {$items->count()} left", "{$items->count()} में से {$left} बाकी") : $this->say('Everything is in', 'सब रख दिया') }}</div></div>
            </div>
        </x-filament::section>
        <div style="background:#fff;border:1px solid #D5DFD9;border-radius:12px;overflow:hidden">
            @foreach ($groups as [$label, $list])
                @continue($list->isEmpty())
                <div class="pk-head">{{ $label }}</div>
                @foreach ($list as $i)
                    <div class="pk-row {{ $i->packed ? 'pk-on' : '' }}" wire:key="i{{ $i->id }}">
                        <button type="button" role="checkbox" aria-checked="{{ $i->packed ? 'true' : 'false' }}" wire:click="tick({{ $i->id }})" style="display:flex;align-items:center;gap:16px;flex:1">
                            <span class="pk-box">{{ $i->packed ? '✓' : '' }}</span>
                            <span style="flex:1"><span class="pk-name">{{ $name($i) }}</span><br><span class="pk-sub">{{ $hi ? $i->label_hi : $i->label_en }}</span></span>
                            <span class="pk-qty">× {{ $i->qty }}</span>
                        </button>
                        @unless ($i->packed){{ ($this->missingAction)(['id' => $i->id]) }}@endunless
                    </div>
                @endforeach
            @endforeach
        </div>
        <x-filament::button size="xl" wire:click="finish" :disabled="$left > 0" style="width:100%">{{ $left ? $this->say("Tick the {$left} items left", "बाकी {$left} सामग्री पर निशान लगाएं") : $this->say('Finish, order is packed', 'पैकिंग पूरी हुई') }}</x-filament::button>
    @else
        @forelse ($this->queue() as $q)
            @php($done = $q->items->where('status', '!=', 'removed'))
            <x-filament::section wire:key="q{{ $q->id }}">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
                    <div style="flex:1;min-width:200px"><div style="font-size:19px;font-weight:700;{{ $q->slot_starts_at->lt(now()->addMinutes(90)) ? 'color:#B5162F' : '' }}">{{ $q->slotLabel() }}</div><div style="font-size:17px">{{ $q->puja ? $name($q->puja) : $this->say('Shop order', 'दुकान से ऑर्डर') }}, {{ $this->say($done->count().' items', $done->count().' सामग्री') }}</div><div class="pk-sub">{{ $q->public_no }}, {{ $name($q->zone) }}@if ($q->packer), {{ $this->say("{$q->packer->name} is packing", "{$q->packer->name} पैक कर रहे हैं") }} ({{ $done->where('packed', true)->count() }}/{{ $done->count() }})@endif</div></div>
                    <x-filament::button size="lg" wire:click="open({{ $q->id }})" :color="$q->status->value === 'packing' ? 'gray' : 'primary'">{{ $q->status->value === 'packing' ? $this->say('Continue', 'जारी रखें') : $this->say('Pack this', 'पैक करें') }}</x-filament::button>
                </div>
            </x-filament::section>
        @empty
            <x-filament::section>{{ $this->say('Nothing to pack right now.', 'अभी पैक करने के लिए कुछ नहीं है।') }}</x-filament::section>
        @endforelse
    @endif
    <x-filament-actions::modals />
</x-filament-panels::page>
