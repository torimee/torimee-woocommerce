<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Gateway\TorimeeGateway;
use Torimee\WooCommerce\Payments\ApplyPaymentState;
use Torimee\WooCommerce\Payments\OrderMeta;
use Torimee\WooCommerce\Support\Logger;
use WC_Order;

/**
 * The customer may return before the webhook: an order still pending on the thank-you page (classic and block
 * checkout) is checked with GET /v1/payments/{id} before the page renders.
 */
final class SyncPaymentOnThankYou extends Action
{
    public string $hook = 'template_redirect';

    public int $acceptedArgs = 0;

    public function handle(): void
    {
        if (!is_order_received_page()) {
            return;
        }

        $orderId = get_query_var('order-received');
        $order = wc_get_order(is_numeric($orderId) ? absint($orderId) : 0);
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key is the authorization
        $key = isset($_GET['key']) && is_string($_GET['key']) ? sanitize_text_field(wp_unslash($_GET['key'])) : '';

        if (
            !$order instanceof WC_Order || !hash_equals($order->get_order_key(), $key)
            || $order->get_payment_method() !== TorimeeGateway::ID || !$order->has_status('pending')
        ) {
            return;
        }

        $paymentId = OrderMeta::paymentId($order);

        if ($paymentId === null) {
            return;
        }

        try {
            (new ApplyPaymentState())->handle($order, Client::fromSettings()->payment($paymentId));
        } catch (ApiException $exception) {
            Logger::error("Thank-you page check of payment {$paymentId}: {$exception->errorCode}");
        }
    }
}
