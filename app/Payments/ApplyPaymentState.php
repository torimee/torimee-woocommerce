<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\Payment;
use Torimee\WooCommerce\Api\PaymentStatus;
use WC_Order;

/**
 * Applies a Torimee payment state to its order — from a webhook, the thank-you page check or `wp torimee sync`.
 * The customer's return itself never changes the order.
 */
final class ApplyPaymentState
{
    public function handle(WC_Order $order, Payment $payment): void
    {
        if (!in_array($payment->id, OrderMeta::paymentIds($order), true)) {
            return;
        }

        if ($payment->status->isPaid()) {
            $this->paid($order, $payment);

            return;
        }

        // An older attempt ending does not affect the order while a newer payment is open.
        if ($payment->id !== OrderMeta::paymentId($order) || !$order->has_status('pending')) {
            return;
        }

        match ($payment->status) {
            PaymentStatus::Expired, PaymentStatus::Declined => $order->update_status(
                'failed',
                /* translators: %s: Torimee payment id */
                sprintf(__('Torimee payment %s was not completed in time.', 'torimee'), $payment->id),
            ),
            PaymentStatus::Cancelled => $order->update_status(
                'cancelled',
                /* translators: %s: Torimee payment id */
                sprintf(__('Torimee payment %s was cancelled.', 'torimee'), $payment->id),
            ),
            default => null,
        };
    }

    private function paid(WC_Order $order, Payment $payment): void
    {
        if ($order->is_paid()) {
            return;
        }

        $previous = $order->get_status();
        $order->payment_complete($payment->id);

        $order->add_order_note(in_array($previous, ['failed', 'cancelled'], true)
            /* translators: 1: Torimee payment id, 2: previous order status */
            ? sprintf(__('Torimee confirmed payment %1$s after the order was %2$s — check the stock and the order.', 'torimee'), $payment->id, $previous)
            /* translators: %s: Torimee payment id */
            : sprintf(__('Torimee confirmed payment %s.', 'torimee'), $payment->id));
    }
}
