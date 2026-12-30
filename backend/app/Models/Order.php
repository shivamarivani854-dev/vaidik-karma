<?php

namespace App\Models;

use App\Domain\Orders\OrderStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends BaseModel
{
    use HasPublicId;

    protected $casts = [
        'status' => OrderStatus::class,
        'address_snapshot' => 'array',
        'puja_at' => 'datetime',
        'slot_starts_at' => 'datetime',
        'slot_ends_at' => 'datetime',
        'placed_at' => 'datetime',
        'delivered_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }

    public function puja(): BelongsTo
    {
        return $this->belongsTo(Puja::class);
    }

    public function slotTemplate(): BelongsTo
    {
        return $this->belongsTo(SlotTemplate::class);
    }

    public function packer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'packer_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function history(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(OrderIssue::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function attribution(): HasOne
    {
        return $this->hasOne(OrderAttribution::class);
    }

    public function capturedPayment(): ?Payment
    {
        return $this->payments()->whereIn('status', ['captured', 'partly_refunded'])->first();
    }

    public function isCod(): bool
    {
        return $this->payment_method === 'cod';
    }

    public function slotLabel(): string
    {
        $tz = config('vkk.timezone');

        return $this->slot_starts_at->timezone($tz)->format('d M, g A').'–'.$this->slot_ends_at->timezone($tz)->format('g A');
    }
}
