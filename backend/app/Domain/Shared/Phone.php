<?php

namespace App\Domain\Shared;

class Phone
{
    /** Accepts 98390 12345, 09839012345 or +91… and returns +919839012345, or null. */
    public static function normalise(?string $raw): ?string
    {
        $d = preg_replace('/\D/', '', (string) $raw);
        $d = preg_replace('/^(0|91)(?=\d{10}$)/', '', $d);

        return preg_match('/^[6-9]\d{9}$/', $d) ? '+91'.$d : null;
    }
}
