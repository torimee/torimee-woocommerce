<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Api\Payment;
use WC_Order;

/**
 * POST /v1/payments for the order. Every call is a new attempt with its own Idempotency-Key ({order_id}-{attempt}),
 * so a retry after a failed payment or a changed cart is never rejected as a reused key.
 */
final readonly class CreatePayment
{
    public function __construct(private Client $client, private Currencies $currencies)
    {
    }

    public function handle(WC_Order $order, string $returnUrl, string $cancelUrl, string $webhookUrl): Payment
    {
        $decimals = $this->currencies->decimals($order->get_currency());

        $attempt = OrderMeta::nextAttempt($order);
        $order->save();

        $payment = $this->client->createPayment(
            PaymentPayload::fromOrder($order, $decimals, $returnUrl, $cancelUrl, $webhookUrl),
            "{$order->get_id()}-{$attempt}",
        );

        OrderMeta::addPayment($order, $payment->id);
        $order->save();

        return $payment;
    }
}
