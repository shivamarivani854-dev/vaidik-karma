<?php

namespace App\Domain\Catalog;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Finds a product by how its name sounds, so agarbathi, naryal and नारीयल all work.
 * Hindi and English spellings are turned into the same short sound key and compared.
 */
class Finder
{
    private const HINDI = [
        'क्ष' => 'ksh', 'ज्ञ' => 'gy', 'श्र' => 'shr', 'क' => 'k', 'ख' => 'kh', 'ग' => 'g', 'घ' => 'gh', 'ङ' => 'n', 'च' => 'ch', 'छ' => 'chh', 'ज' => 'j', 'झ' => 'jh', 'ञ' => 'n',
        'ट' => 't', 'ठ' => 'th', 'ड' => 'd', 'ढ' => 'dh', 'ण' => 'n', 'त' => 't', 'थ' => 'th', 'द' => 'd', 'ध' => 'dh', 'न' => 'n', 'प' => 'p', 'फ' => 'ph', 'ब' => 'b', 'भ' => 'bh', 'म' => 'm',
        'य' => 'y', 'र' => 'r', 'ल' => 'l', 'व' => 'v', 'श' => 'sh', 'ष' => 'sh', 'स' => 's', 'ह' => 'h', 'ा' => 'a', 'ि' => 'i', 'ी' => 'i', 'ु' => 'u', 'ू' => 'u', 'ृ' => 'ri', 'े' => 'e', 'ै' => 'ai', 'ो' => 'o', 'ौ' => 'au',
        'अ' => 'a', 'आ' => 'a', 'इ' => 'i', 'ई' => 'i', 'उ' => 'u', 'ऊ' => 'u', 'ऋ' => 'ri', 'ए' => 'e', 'ऐ' => 'ai', 'ओ' => 'o', 'औ' => 'au', 'ं' => 'n', 'ँ' => '', 'ः' => '', '्' => '', '़' => '',
    ];

    /** ghee, ghi, gee and घी all become "gi". */
    public static function sound(string $word): string
    {
        $w = strtolower(strtr(\Normalizer::normalize($word, \Normalizer::FORM_D), self::HINDI));
        $w = strtr($w, ['ee' => 'i', 'oo' => 'u', 'ph' => 'f', 'w' => 'v', 'z' => 'j', 'q' => 'k', 'x' => 'ks']);
        $w = preg_replace('/(?<=[bcdgjkpst])h+/', '', $w);
        $w = preg_replace('/[^a-z0-9]/', '', $w);
        $w = preg_replace('/(.)\1+/', '$1', $w);
        $short = str_replace('a', '', $w);

        return $short !== '' ? $short : $w;
    }

    /** 2 the same sound, 1 close enough, 0 different. Short words must match exactly. */
    public static function likeness(string $a, string $b): int
    {
        if ($a === $b) {
            return 2;
        }
        $n = max(strlen($a), strlen($b));

        return $n > 3 && levenshtein($a, $b) <= ($n > 5 ? 2 : 1) ? 1 : 0;
    }

    public static function words(string $text): array
    {
        return array_values(array_filter(preg_split('/[^\p{L}\p{M}\p{N}]+/u', mb_strtolower($text)), fn ($w) => $w !== ''));
    }

    /** @return Collection<int, Product> best match first; every word has to be found */
    public static function bySound(string $query, int $limit = 20): Collection
    {
        $wanted = array_map(self::sound(...), self::words($query));
        if (! $wanted) {
            return collect();
        }

        return Product::where('is_active', true)->with('category', 'variants.stock')->get()
            ->map(function (Product $p) use ($wanted) {
                $have = array_unique(array_map(self::sound(...), self::words($p->search_text)));
                $score = 0;
                foreach ($wanted as $w) {
                    $best = max(array_map(fn ($h) => self::likeness($w, $h), $have) ?: [0]);
                    if ($best === 0) {
                        return null;
                    }
                    $score += $best;
                }

                return [$score, $p];
            })
            ->filter()->sortByDesc(fn ($x) => $x[0])->take($limit)->pluck(1)->values();
    }
}
