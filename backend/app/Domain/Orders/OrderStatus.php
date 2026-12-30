<?php

namespace App\Domain\Orders;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case PendingPayment = 'pending_payment';
    case Placed = 'placed';
    case Confirmed = 'confirmed';
    case Packing = 'packing';
    case Packed = 'packed';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case DeliveryFailed = 'delivery_failed';
    case IssueReported = 'issue_reported';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    /** Only these moves are possible. */
    public function next(): array
    {
        return match ($this) {
            self::PendingPayment => [self::Placed, self::Cancelled],
            self::Placed => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Packing, self::Cancelled],
            self::Packing => [self::Packed, self::Cancelled], // from here only support can cancel
            self::Packed => [self::OutForDelivery],
            self::OutForDelivery => [self::Delivered, self::DeliveryFailed],
            self::DeliveryFailed => [self::Packed, self::Refunded],
            self::Delivered => [self::Completed, self::IssueReported],
            self::IssueReported => [self::Completed],
            self::Cancelled => [self::Refunded],
            self::Completed, self::Refunded => [],
        };
    }

    public function canBecome(self $to): bool
    {
        return in_array($to, $this->next(), true);
    }

    public function customerCanCancel(): bool
    {
        return in_array($this, [self::PendingPayment, self::Placed, self::Confirmed], true);
    }

    public static function open(): array
    {
        return [self::Placed, self::Confirmed, self::Packing, self::Packed, self::OutForDelivery, self::DeliveryFailed];
    }

    public function getLabel(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingPayment, self::DeliveryFailed => 'warning',
            self::Placed, self::IssueReported => 'danger',
            self::Confirmed, self::Packing, self::Packed, self::OutForDelivery => 'info',
            self::Delivered, self::Completed => 'success',
            self::Cancelled, self::Refunded => 'gray',
        };
    }
}
