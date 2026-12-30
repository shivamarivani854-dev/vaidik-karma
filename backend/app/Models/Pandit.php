<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Pandit extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'languages' => 'array',
        'code_changed' => 'boolean',
        'is_listed' => 'boolean',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pujas(): BelongsToMany
    {
        return $this->belongsToMany(Puja::class);
    }

    public function zones(): BelongsToMany
    {
        return $this->belongsToMany(Zone::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(PointWallet::class);
    }

    public function kycDocuments(): HasMany
    {
        return $this->hasMany(PanditKycDocument::class);
    }

    public function lists(): HasMany
    {
        return $this->hasMany(PanditList::class);
    }

    public function attributions(): HasMany
    {
        return $this->hasMany(OrderAttribution::class);
    }

    public function ledger(): HasMany
    {
        return $this->hasMany(PointLedger::class);
    }

    public function isVerified(): bool
    {
        return $this->status === 'verified';
    }

    /** Suspended and rejected Pandits cannot be used for a discount. Applied ones can; their points wait. */
    public function canRefer(): bool
    {
        return ! in_array($this->status, ['suspended', 'rejected'], true);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
