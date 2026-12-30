<?php

namespace App\Domain\Quotes;

use App\Domain\Catalog\Finder;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * Turns quickly typed lines ("देसी घी आधा किलो", "supari 11") into catalog lines.
 * It only drafts: staff check every line before the quote goes out.
 */
class ListReader
{
    private const NUMBERS = ['सवा' => 1.25, 'sava' => 1.25, 'आधा' => 0.5, 'आधी' => 0.5, 'aadha' => 0.5, 'adha' => 0.5, 'half' => 0.5, 'डेढ़' => 1.5, 'dedh' => 1.5, 'ढाई' => 2.5, 'dhai' => 2.5, 'एक' => 1, 'ek' => 1, 'दो' => 2, 'do' => 2, 'पांच' => 5, 'पाँच' => 5, 'panch' => 5, 'ग्यारह' => 11, 'gyarah' => 11];

    // unit => [kind, how many base units]
    private const UNITS = [
        'किलो' => ['g', 1000], 'किलोग्राम' => ['g', 1000], 'kilo' => ['g', 1000], 'kg' => ['g', 1000], 'ग्राम' => ['g', 1], 'gram' => ['g', 1], 'gm' => ['g', 1], 'g' => ['g', 1], 'पाव' => ['g', 250], 'pav' => ['g', 250], 'pao' => ['g', 250],
        'लीटर' => ['ml', 1000], 'litre' => ['ml', 1000], 'liter' => ['ml', 1000], 'l' => ['ml', 1000], 'मिली' => ['ml', 1], 'ml' => ['ml', 1], 'मीटर' => ['m', 1], 'meter' => ['m', 1], 'metre' => ['m', 1], 'm' => ['m', 1],
    ];

    private const COUNTED = ['नग', 'पीस', 'pieces', 'piece', 'pcs', 'pc', 'nag', 'गोला', 'गोले', 'roll', 'rolls', 'पत्ते', 'leaves', 'माला', 'garland', 'garlands', 'sticks', 'packet', 'पैकेट', 'दर्जन', 'dozen'];

    private const SKIP = ['का', 'की', 'के', 'और', 'ka', 'ki', 'ke', 'aur', 'and', 'of', 'the'];

    public static function read(string $text): array
    {
        $products = Product::where('is_active', true)->with('variants')->get()
            ->map(fn (Product $p) => ['p' => $p, 'keys' => array_unique(array_map(Finder::sound(...), array_diff(Finder::words($p->search_text), self::SKIP)))]);

        return collect(preg_split('/\R/u', $text))->map(fn ($l) => trim($l, " \t-•*.,"))->filter()->map(fn ($l) => self::line($l, $products))->values()->all();
    }

    private static function line(string $line, Collection $products): array
    {
        [$words, $kind, $amount] = self::split($line);
        $p = self::product($words, $products);
        if (! $p) {
            return ['raw_text' => $line, 'variant_id' => null, 'qty' => 1, 'unit_price_paise' => null, 'availability' => 'available', 'note' => null];
        }
        [$v, $qty] = self::size($p, $words, $kind, $amount);

        return ['raw_text' => $line, 'variant_id' => $v->id, 'qty' => max(1, min(99, $qty)), 'unit_price_paise' => $v->price_paise, 'availability' => $v->sellable() ? 'available' : 'unavailable', 'note' => null];
    }

    /** @return array{0: array, 1: ?string, 2: ?float} the name words, and the amount if one was written */
    private static function split(string $line): array
    {
        $line = strtr($line, ['०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9']);
        $line = preg_replace('/(\d)(\p{L})/u', '$1 $2', $line);
        preg_match_all('/\d+(?:\.\d+)?|[\p{L}\p{M}]+/u', mb_strtolower($line), $m);
        $names = [];
        $number = $kind = null;
        $scale = 1;
        foreach ($m[0] as $w) {
            $w = \Normalizer::normalize($w, \Normalizer::FORM_C);
            if (is_numeric($w)) {
                $number = (float) $w;
            } elseif (isset(self::NUMBERS[$w])) {
                $number = self::NUMBERS[$w];
            } elseif (isset(self::UNITS[$w])) {
                [$kind, $scale] = self::UNITS[$w];
                $number ??= 1;
            } elseif (in_array($w, self::COUNTED, true)) {
                $kind ??= 'n';
                $scale = in_array($w, ['दर्जन', 'dozen'], true) ? 12 : $scale;
                $names[] = $w; // "पत्ते" and "माला" also say which product is meant
            } elseif (! in_array($w, self::SKIP, true)) {
                $names[] = $w;
            }
        }

        return [$names, $number === null ? null : ($kind ?? 'n'), $number === null ? null : $number * $scale];
    }

    private static function product(array $words, Collection $products): ?Product
    {
        $keys = array_unique(array_map(Finder::sound(...), $words));
        $best = null;
        $top = 0;
        foreach ($products as $x) {
            $score = 0;
            foreach ($keys as $k) {
                $hit = max(array_map(fn ($h) => Finder::likeness($k, $h), $x['keys']) ?: [0]);
                $score += $hit === 2 ? 10 : $hit * 4;
            }
            // Between two products that match equally, the one with the shorter name is the plainer thing.
            $score = $score > 0 ? $score - count(Finder::words($x['p']->name_hi)) * 0.1 : 0;
            if ($score > $top) {
                [$best, $top] = [$x['p'], $score];
            }
        }

        // One vague match out of several words is a guess, not an answer. Leave it for staff.
        return $top >= (count($keys) > 1 ? 9 : 3.5) ? $best : null;
    }

    /** @return array{0: ProductVariant, 1: int} */
    private static function size(Product $p, array $words, ?string $kind, ?float $amount): array
    {
        $variants = $p->variants->where('is_active', true)->values();
        $count = $kind === 'n' ? (int) ceil($amount) : 1;

        // "तांबे का कलश": a word that names the size or metal decides.
        $named = $variants->first(fn ($v) => collect(Finder::words($v->label_hi.' '.$v->label_en))->contains(fn ($l) => mb_strlen($l) > 3 && ! is_numeric($l) && ! in_array($l, self::COUNTED, true) && ! isset(self::UNITS[$l])
            && collect($words)->contains(fn ($w) => mb_strlen($w) > 3 && Finder::likeness(Finder::sound($w), Finder::sound($l)) > 0 && ! str_contains($p->search_text, $w))));
        if ($named) {
            return [$named, $count];
        }
        if ($amount === null) {
            return [$variants->first(), 1];
        }
        $sized = $variants->map(function ($v) use ($kind) {
            [, $k, $a] = self::split($v->label_en);

            return $k === $kind && $a > 0 ? ['v' => $v, 'a' => $a] : null;
        })->filter()->sortBy('a')->values();
        if ($sized->isEmpty()) {
            return [$variants->first(), $count];
        }
        $fit = $sized->first(fn ($s) => $s['a'] >= $amount - 0.001) ?? $sized->last();

        return [$fit['v'], (int) ceil($amount / $fit['a'] - 0.001)];
    }
}
