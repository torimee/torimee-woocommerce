<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\RestApiRoutes;

use Throwable;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Api\ShopSignature;
use Torimee\WooCommerce\Gateway\Settings;
use Torimee\WooCommerce\Payments\ApplyPaymentState;
use Torimee\WooCommerce\Payments\Currencies;
use Torimee\WooCommerce\Payments\HandleWebhookEvent;
use Torimee\WooCommerce\Payments\RecordRefundOutcome;
use Torimee\WooCommerce\Support\Logger;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * POST /wp-json/torimee/v1/webhook — Torimee events signed like /v1 requests (ShopSignature). A non-2xx answer makes
 * Torimee retry (1m, 5m, 30m, 2h, 6h, 24h).
 */
final class WebhookRoute extends RestApiRoute
{
    public string $route = 'webhook';

    public string $methods = 'POST';

    public function permission(WP_REST_Request $request): bool|WP_Error
    {
        // Signed as the path with query Torimee called, so the raw request URI is compared.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- signed value, compared byte for byte
        $uri = isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';

        $valid = ShopSignature::verify(
            Settings::load()->secret,
            $request->get_header('X-Torimee-Timestamp'),
            $request->get_header('X-Torimee-Signature'),
            'POST',
            ShopSignature::uriOf($uri),
            $request->get_body(),
        );

        // Torimee also names the shop key; it must be the key of the saved secret.
        $key = $request->get_header('X-Torimee-Key');
        $valid = $valid && ($key === null || $key === ShopSignature::keyOf(Settings::load()->secret));

        return $valid ?: new WP_Error('torimee_invalid_signature', 'The Torimee signature is missing, invalid or expired.', ['status' => 401]);
    }

    public function handle(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $event = json_decode($request->get_body(), true);

        if (!is_array($event)) {
            return new WP_Error('torimee_invalid_payload', 'The webhook body is not JSON.', ['status' => 400]);
        }

        $handler = new HandleWebhookEvent(new ApplyPaymentState(), new RecordRefundOutcome(), new Currencies(Client::fromSettings()));

        try {
            $result = $handler->handle($event);
        } catch (Throwable $exception) {
            Logger::error('Webhook failed: ' . $exception->getMessage());

            return new WP_Error('torimee_webhook_failed', 'The webhook could not be processed.', ['status' => 500]);
        }

        return new WP_REST_Response(['result' => $result], 200);
    }
}
