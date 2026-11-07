<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Commands;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Payments\OrderMeta;
use WC_Order;
use WP_CLI;

final class PaymentCommand extends Command
{
    public string $name = 'payment';

    public string $shortdesc = 'Shows the Torimee payment of an order (GET /v1/payments/{id}).';

    public function synopsis(): array
    {
        return [['type' => 'positional', 'name' => 'order_id', 'description' => 'WooCommerce order id.']];
    }

    public function __invoke(array $args, array $assocArgs): void
    {
        $order = wc_get_order((int)($args[0] ?? 0));
        $paymentId = $order instanceof WC_Order ? OrderMeta::paymentId($order) : null;

        if ($paymentId === null) {
            WP_CLI::error('The order has no Torimee payment.');

            return;
        }

        try {
            $payment = Client::fromSettings()->payment($paymentId);
        } catch (ApiException $exception) {
            WP_CLI::error("{$exception->errorCode}: {$exception->getMessage()}");

            return;
        }

        WP_CLI::log((string)wp_json_encode($payment, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
