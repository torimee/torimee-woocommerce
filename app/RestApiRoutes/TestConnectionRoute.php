<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\RestApiRoutes;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Payments\Currencies;
use Torimee\WooCommerce\Support\Arr;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/torimee/v1/test-connection — "Test connection" in the gateway settings (GET /v1/shop).
 */
final class TestConnectionRoute extends RestApiRoute
{
    public string $route = 'test-connection';

    public string $methods = 'POST';

    public function permission(WP_REST_Request $request): bool
    {
        return current_user_can('manage_woocommerce');
    }

    public function handle(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        Currencies::forget();

        try {
            $shop = Client::fromSettings()->shop();
        } catch (ApiException $exception) {
            return new WP_Error('torimee_connection_failed', sprintf(
                /* translators: %s: error message */
                __('Connection failed: %s', 'torimee'),
                $exception->getMessage(),
            ), ['status' => 502]);
        }

        $currencies = is_array($shop['currencies'] ?? null) ? array_filter($shop['currencies'], 'is_string') : [];
        $message = sprintf(
            /* translators: 1: shop name in Torimee, 2: currency codes */
            __('Connected to the Torimee shop "%1$s". Currencies: %2$s.', 'torimee'),
            Arr::nullableString($shop, 'name') ?? '',
            $currencies === [] ? '—' : implode(', ', $currencies),
        );

        if (Arr::nullableString($shop, 'environment') === 'sandbox') {
            $sandbox = is_array($shop['sandbox'] ?? null) ? Arr::nullableString($shop['sandbox'], 'name') : null;
            $message .= ' ' . sprintf(
                /* translators: %s: name of the Torimee test account */
                __('Test mode · %s: payments go to a Torimee test account, no real money is charged.', 'torimee'),
                $sandbox ?? '—',
            );
        }

        return new WP_REST_Response(['message' => $message]);
    }
}
