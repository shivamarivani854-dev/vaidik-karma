<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use DomainException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductVariant extends BaseModel
{
    use HasPublicId, SoftDeletes;

    protected $casts = ['is_active' => 'boolean', 'mrp_paise' => 'integer', 'price_paise' => 'integer'];

    protected static function booted(): void
    {
        static::saving(function (ProductVariant $v) {
            // Legal Metrology: packaged goods cannot be sold above MRP.
            if ($v->price_paise > $v->mrp_paise) {
                throw new DomainException("Selling price cannot be above MRP for {$v->sku}.");
            }
        });
        static::saved(function (ProductVariant $v) {
            if ($v->wasRecentlyCreated || $v->wasChanged(['price_paise', 'mrp_paise'])) {
                PriceHistory::create(['variant_id' => $v->id, 'mrp_paise' => $v->mrp_paise, 'price_paise' => $v->price_paise, 'effective_from' => now()]);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function stock(): HasOne
    {
        return $this->hasOne(StockLevel::class, 'variant_id');
    }

    public function priceHistory(): HasMany
    {
        return $this->hasMany(PriceHistory::class, 'variant_id');
    }

    /** How many can be sold now. Daily items have no shelf count, so only the per-order limit applies. */
    public function sellable(): int
    {
        $s = $this->stock;
        if (! $this->is_active || ! $this->product?->is_active || ! $s) {
            return 0;
        }
        if ($s->availability_mode === 'daily') {
            return $s->available_today ? $this->max_per_order : 0;
        }

        return max(0, min($this->max_per_order, $s->on_hand - $s->reserved));
    }

    public function fullName(): string
    {
        return $this->product?->name_en.' ('.$this->label_en.')';
    }
}
