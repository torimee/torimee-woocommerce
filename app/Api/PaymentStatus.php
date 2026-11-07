<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

/**
 * Payment states in Torimee (docs/PLAN.md §6).
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Declined = 'declined';

    public function isPaid(): bool
    {
        return in_array($this, [self::Paid, self::PartiallyRefunded, self::Refunded], true);
    }
}
