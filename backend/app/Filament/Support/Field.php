<?php

namespace App\Filament\Support;

use App\Domain\Catalog\Finder;
use App\Domain\Shared\Money;
use App\Models\ProductVariant;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;

/** Staff type rupees and percent. The database keeps paise and basis points. */
class Field
{
    public static function rupees(string $name): TextInput
    {
        return TextInput::make($name)->prefix('₹')->numeric()->minValue(0)->step(0.01)
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round($state * 100));
    }

    public static function percent(string $name): TextInput
    {
        return TextInput::make($name)->suffix('%')->numeric()->minValue(0)->maxValue(100)->step(0.01)
            ->formatStateUsing(fn ($state) => $state === null ? null : $state / 100)
            ->dehydrateStateUsing(fn ($state) => $state === null || $state === '' ? null : (int) round($state * 100));
    }

    public static function money(string $name): TextColumn
    {
        return TextColumn::make($name)->formatStateUsing(fn ($state) => Money::format((int) $state))->alignEnd();
    }

    /** Finds a catalog item by its Hindi, English or Hinglish name. */
    public static function variant(string $name = 'variant_id'): Select
    {
        return Select::make($name)->searchable()
            ->getSearchResultsUsing(function (string $search) {
                $q = ProductVariant::query()->where('is_active', true)->with('product');
                foreach (array_filter(preg_split('/\s+/u', mb_strtolower($search))) as $w) {
                    $q->whereHas('product', fn ($p) => $p->where('search_text', 'like', "%{$w}%"));
                }

                $found = $q->limit(30)->get();
                if ($found->isEmpty()) {
                    $found = Finder::bySound($search, 10)->flatMap(fn ($p) => $p->variants->where('is_active', true)->each->setRelation('product', $p));
                }

                return $found->mapWithKeys(fn ($v) => [$v->id => self::variantLabel($v)])->all();
            })
            ->getOptionLabelUsing(fn ($value) => ($v = ProductVariant::with('product')->find($value)) ? self::variantLabel($v) : null);
    }

    public static function variantLabel(ProductVariant $v): string
    {
        return "{$v->product->name_hi} · {$v->product->name_en}, {$v->label_en} – ".Money::format($v->price_paise);
    }
}
