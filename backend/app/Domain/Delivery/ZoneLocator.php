<?php

namespace App\Domain\Delivery;

use App\Models\Zone;

class ZoneLocator
{
    /** The map pin decides. Without a pin, the PIN code does. */
    public static function find(?float $lat, ?float $lng, ?string $pincode): ?Zone
    {
        $zones = Zone::where('is_active', true)->get();
        if ($lat !== null && $lng !== null) {
            $hit = $zones->first(fn (Zone $z) => $z->polygon && self::inside($lat, $lng, $z->polygon));
            if ($hit) {
                return $hit;
            }
        }

        return $pincode ? $zones->first(fn (Zone $z) => in_array($pincode, $z->pincodes ?? [], true)) : null;
    }

    public static function inside(float $lat, float $lng, array $poly): bool
    {
        $in = false;
        for ($i = 0, $j = count($poly) - 1; $i < count($poly); $j = $i++) {
            [$yi, $xi] = $poly[$i];
            [$yj, $xj] = $poly[$j];
            if (($yi > $lat) !== ($yj > $lat) && $lng < ($xj - $xi) * ($lat - $yi) / ($yj - $yi) + $xi) {
                $in = ! $in;
            }
        }

        return $in;
    }
}
