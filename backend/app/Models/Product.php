<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends BaseModel
{
    use HasPublicId, SoftDeletes;

    protected $casts = [
        'synonyms' => 'array',
        'is_perishable' => 'boolean',
        'is_food' => 'boolean',
        'discountable' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('price_paise');
    }

    protected static function booted(): void
    {
        // Hindi, English and Hinglish spellings all go into one search column.
        static::saving(fn (Product $p) => $p->search_text = mb_strtolower(implode(' ', [
            $p->name_en, $p->name_hi, ...($p->synonyms ?? []),
        ])));
    }

    public function imageUrl(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }
}
