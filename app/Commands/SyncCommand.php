<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Commands;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Payments\ApplyPaymentState;
use Torimee\WooCommerce\Payments\OrderMeta;
use WC_Order;
use WP_CLI;

final class SyncCommand extends Command
{
    public string $name = 'sync';

    public string $shortdesc = 'Applies the Torimee payment state to an order (as a webhook would).';

    public function synopsis(): array
    {
        return [['type' => 'positional', 'name' => 'order_id', 'description' => 'WooCommerce order id.']];
    }

    public function __invoke(array $args, array $assocArgs): void
    {
        $order = wc_get_order((int)($args[0] ?? 0));
        $paymentId = $order instanceof WC_Order ? OrderMeta::paymentId($order) : null;

        if (!$order instanceof WC_Order || $paymentId === null) {
            WP_CLI::error('The order has no Torimee payment.');

            return;
        }

        try {
            $payment = Client::fromSettings()->payment($paymentId);
        } catch (ApiException $exception) {
            WP_CLI::error("{$exception->errorCode}: {$exception->getMessage()}");

            return;
        }

        (new ApplyPaymentState())->handle($order, $payment);
        WP_CLI::success("Payment {$payment->id}: {$payment->status->value}, order: {$order->get_status()}.");
    }
}
