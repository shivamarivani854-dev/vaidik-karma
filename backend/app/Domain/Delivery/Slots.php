<?php

namespace App\Domain\Delivery;

use App\Domain\Shared\Problem;
use App\Domain\Shared\Rules;
use App\Models\SlotCapacity;
use App\Models\SlotTemplate;
use App\Models\Zone;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Which delivery slots can be offered. The one promise: samagri arrives before the puja. */
class Slots
{
    public static function times(string $date, SlotTemplate $s): array
    {
        $tz = config('vkk.timezone');

        return [Carbon::parse("{$date} {$s->starts_at}", $tz), Carbon::parse("{$date} {$s->ends_at}", $tz)];
    }

    /** Null when the slot is fine, otherwise the reason it is not. Pure: the clock is passed in. */
    public static function whyNot(CarbonInterface $start, CarbonInterface $end, ?CarbonInterface $pujaAt, bool $perishable, CarbonInterface $now, array $rules): ?string
    {
        if ($pujaAt && $end->copy()->addMinutes($rules['puja_buffer_minutes'])->gt($pujaAt)) {
            return 'too_close_to_puja';
        }
        if ($now->copy()->addMinutes($rules['same_day_lead_minutes'])->gt($start)) {
            return 'too_soon';
        }
        if ($perishable) {
            $local = $now->copy()->setTimezone(config('vkk.timezone'));
            $day = $start->copy()->setTimezone(config('vkk.timezone'));
            $late = $local->hour >= $rules['perishable_cutoff_hour'];
            $sameDay = $local->isSameDay($day);
            $nextMorning = $local->copy()->addDay()->isSameDay($day) && $day->hour < $rules['perishable_same_day_from_hour'];
            if ($sameDay && $day->hour < $rules['perishable_same_day_from_hour']) {
                return 'perishable_cutoff';
            }
            if ($late && $nextMorning) {
                return 'perishable_cutoff';
            }
        }

        return null;
    }

    /** Every slot of a day. Slots that cannot be chosen say why, so the app can explain. */
    public static function forDay(Zone $zone, string $date, ?CarbonInterface $pujaAt, bool $perishable): array
    {
        $rules = Rules::all();
        $booked = SlotCapacity::where('zone_id', $zone->id)->where('date', $date)->get()->keyBy('slot_template_id');

        return SlotTemplate::where('is_active', true)->orderBy('starts_at')->get()->map(function (SlotTemplate $s) use ($date, $pujaAt, $perishable, $rules, $booked) {
            [$start, $end] = self::times($date, $s);
            $row = $booked->get($s->id);
            $left = $row ? max(0, $row->capacity - $row->booked) : $s->capacity;
            $reason = self::whyNot($start, $end, $pujaAt, $perishable, now(), $rules)
                ?? ($row?->is_paused ? 'paused' : null) ?? ($left === 0 ? 'full' : null);

            return ['id' => $s->id, 'date' => $date, 'starts_at' => $start->toIso8601String(), 'ends_at' => $end->toIso8601String(), 'left' => $left, 'available' => $reason === null, 'reason' => $reason];
        })->all();
    }

    /** Must run inside a transaction. The row lock means a slot can never be overbooked. */
    public static function book(Zone $zone, string $date, SlotTemplate $s): void
    {
        SlotCapacity::firstOrCreate(['zone_id' => $zone->id, 'slot_template_id' => $s->id, 'date' => $date], ['capacity' => $s->capacity]);
        $row = SlotCapacity::where(['zone_id' => $zone->id, 'slot_template_id' => $s->id, 'date' => $date])->lockForUpdate()->first();
        if ($row->is_paused || $row->booked >= $row->capacity) {
            throw new Problem('SLOT_FULL', 'This slot just filled up. Pick another one.', 'यह समय अभी भर गया। दूसरा समय चुनें।', 409);
        }
        $row->increment('booked');
    }

    public static function free(int $zoneId, string $date, int $slotId): void
    {
        SlotCapacity::where(['zone_id' => $zoneId, 'slot_template_id' => $slotId, 'date' => $date])->where('booked', '>', 0)->decrement('booked');
    }
}
