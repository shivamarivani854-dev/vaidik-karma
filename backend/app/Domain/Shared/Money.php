<?php

namespace App\Domain\Shared;

class Money
{
    /** ₹1,23,456 with Indian grouping. Paise are shown only when there are any. */
    public static function format(?int $paise): string
    {
        $paise ??= 0;
        $sign = $paise < 0 ? '-' : '';
        $rupees = (string) intdiv(abs($paise), 100);
        $rest = abs($paise) % 100;
        $last = substr($rupees, -3);
        $lead = substr($rupees, 0, -3);
        $grouped = $lead === '' ? $last : preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $lead).','.$last;

        return $sign.'₹'.$grouped.($rest ? '.'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT) : '');
    }

    /** Split an amount across weights without losing a paisa. */
    public static function split(int $amount, array $weights): array
    {
        $total = array_sum($weights);
        if ($total <= 0) {
            return array_map(fn () => 0, $weights);
        }
        $out = $rem = [];
        foreach ($weights as $k => $w) {
            $out[$k] = intdiv($amount * $w, $total);
            $rem[$k] = ($amount * $w) % $total;
        }
        arsort($rem);
        $left = $amount - array_sum($out);
        foreach (array_keys($rem) as $k) {
            if ($left-- <= 0) {
                break;
            }
            $out[$k]++;
        }

        return $out;
    }
}
