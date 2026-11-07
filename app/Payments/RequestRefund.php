<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Api\Refund;
use WC_Order;

/**
 * POST /v1/payments/{id}/refunds for a refund just created in WooCommerce (the outcome arrives as a refund.* webhook).
 */
final readonly class RequestRefund
{
    public function __construct(private Client $client, private Currencies $currencies)
    {
    }

    public function handle(WC_Order $order, string|float $amount, string $reason): Refund
    {
        // payment_complete() stores the paying Torimee payment as the transaction id.
        $paymentId = $order->get_transaction_id() ?: OrderMeta::paymentId($order);

        if ($paymentId === null || $paymentId === '') {
            throw new ApiException(esc_html__('The order has no Torimee payment.', 'torimee'), 0, 'invalid_request_error', 'payment_missing');
        }

        $decimals = $this->currencies->decimals($order->get_currency());

        // wc_create_refund() saves the refund before calling the gateway: the newest one is this refund.
        $refunds = $order->get_refunds();
        $key = $refunds === [] ? 'refund-' . md5($paymentId . $amount . microtime()) : 'refund-' . $refunds[0]->get_id();

        $payload = ['amount' => MinorUnits::fromDecimal($amount, $decimals)];

        if ($reason !== '') {
            $payload['reason'] = mb_substr($reason, 0, 255);
        }

        return $this->client->createRefund($paymentId, $payload, $key);
    }
}
