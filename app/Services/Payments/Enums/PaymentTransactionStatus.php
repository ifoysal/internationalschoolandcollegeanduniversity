<?php

namespace App\Services\Payments\Enums;

use App\Models\PaymentTransaction;

enum PaymentTransactionStatus: string
{
    case Initiated = 'initiated';
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Refunded = 'refunded';

    /** Allowed forward transitions; anything else is rejected. */
    public function canTransitionTo(self $to): bool
    {
        return match ($this) {
            self::Initiated => in_array($to, [self::Pending, self::Paid, self::Failed, self::Cancelled, self::Expired], true),
            self::Pending => in_array($to, [self::Paid, self::Failed, self::Cancelled, self::Expired], true),
            self::Paid => in_array($to, [self::Refunded], true),
            self::Failed, self::Cancelled, self::Expired, self::Refunded => false,
        };
    }

    public static function fromModel(PaymentTransaction $transaction): self
    {
        return self::tryFrom((string) $transaction->status) ?? self::Initiated;
    }
}
