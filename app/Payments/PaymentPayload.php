<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use WC_Order;
use WC_Order_Item_Fee;
use WC_Order_Item_Product;
use WC_Order_Item_Shipping;

/**
 * Body of POST /v1/payments for an order (StorePaymentRequest in Torimee).
 */
final class PaymentPayload
{
    /**
     * @return array<string, mixed>
     */
    public static function fromOrder(WC_Order $order, int $decimals, string $returnUrl, string $cancelUrl, string $webhookUrl): array
    {
        return [
            'external_order_id' => (string)$order->get_id(),
            'amount' => MinorUnits::fromDecimal($order->get_total(), $decimals),
            'currency' => $order->get_currency(),
            /* translators: %s: order number */
            'description' => sprintf(__('Order #%s', 'torimee'), $order->get_order_number()),
            'return_url' => $returnUrl,
            'cancel_url' => $cancelUrl,
            // Torimee posts this payment's events here (RestApiRoutes\WebhookRoute).
            'webhook_url' => $webhookUrl,
            'items' => self::items($order, $decimals),
            'customer' => self::customer($order),
            'metadata' => [
                'order_key' => $order->get_order_key(),
                'platform' => 'woocommerce',
                'wordpress_version' => get_bloginfo('version'),
                'woocommerce_version' => defined('WC_VERSION') ? WC_VERSION : null,
                'plugin_version' => TORIMEE_VERSION,
            ],
        ];
    }

    /**
     * @return array<string, string|null>
     */
    private static function customer(WC_Order $order): array
    {
        $country = strtoupper($order->get_billing_country());

        return [
            'email' => $order->get_billing_email(),
            'first_name' => $order->get_billing_first_name() ?: null,
            'last_name' => $order->get_billing_last_name() ?: null,
            'country' => preg_match('/^[A-Z]{2}$/', $country) === 1 ? $country : null,
            'language' => strtolower(explode('_', get_locale())[0]),
            'ip' => $order->get_customer_ip_address(),
        ];
    }

    /**
     * Products with their final unit price (after discounts, with tax), then shipping and fees.
     *
     * @return list<array{name: string, quantity: int, unit_price: int, category: string|null}>
     */
    private static function items(WC_Order $order, int $decimals): array
    {
        $items = [];

        foreach ($order->get_items(['line_item', 'shipping', 'fee']) as $item) {
            $quantity = max(1, (int)$item->get_quantity());

            $category = match (true) {
                $item instanceof WC_Order_Item_Product => self::category($item),
                $item instanceof WC_Order_Item_Shipping => 'shipping',
                $item instanceof WC_Order_Item_Fee => 'fee',
                default => null,
            };

            $items[] = [
                'name' => $item->get_name(),
                'quantity' => $quantity,
                'unit_price' => max(0, MinorUnits::fromDecimal(wc_format_decimal($order->get_item_total($item, true, false)), $decimals)),
                'category' => $category,
            ];
        }

        return $items;
    }

    private static function category(WC_Order_Item_Product $item): ?string
    {
        $terms = get_the_terms($item->get_product_id(), 'product_cat');

        return is_array($terms) && $terms !== [] ? $terms[0]->name : null;
    }
}
