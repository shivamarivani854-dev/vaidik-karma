<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuoteItem extends BaseModel
{
    public $timestamps = false;

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
