<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\Refund;
use Torimee\WooCommerce\Api\RefundStatus;
use WC_Order;

/**
 * refund.succeeded / refund.failed: the WooCommerce refund exists since process_refund(), so only a note is added.
 */
final class RecordRefundOutcome
{
    public function handle(WC_Order $order, Refund $refund, int $decimals): void
    {
        $amount = MinorUnits::toDecimal($refund->amount, $decimals) . ' ' . $refund->currency;

        if ($refund->status === RefundStatus::Succeeded) {
            /* translators: 1: amount with currency, 2: Torimee refund id */
            $order->add_order_note(sprintf(__('Torimee refund of %1$s succeeded (%2$s).', 'torimee'), $amount, $refund->id));
        } elseif ($refund->status === RefundStatus::Failed) {
            $order->add_order_note(sprintf(
                /* translators: 1: amount with currency, 2: Torimee refund id, 3: error code */
                __('Torimee refund of %1$s failed (%2$s, %3$s). The money was not returned — refund the customer manually.', 'torimee'),
                $amount,
                $refund->id,
                $refund->errorCode ?? '—',
            ));
        }
    }
}
