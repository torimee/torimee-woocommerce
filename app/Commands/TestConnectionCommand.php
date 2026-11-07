<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Commands;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;
use Torimee\WooCommerce\Api\ShopDomain;
use Torimee\WooCommerce\Gateway\Settings;
use WP_CLI;

final class TestConnectionCommand extends Command
{
    public string $name = 'test-connection';

    public string $shortdesc = 'Checks the API URL and shop secret with GET /v1/shop.';

    public function __invoke(array $args, array $assocArgs): void
    {
        $settings = Settings::load();
        WP_CLI::log("API: {$settings->apiUrl}, shop: " . ShopDomain::current());

        try {
            $shop = Client::fromSettings($settings)->shop();
        } catch (ApiException $exception) {
            WP_CLI::error("{$exception->errorCode}: {$exception->getMessage()}");

            return;
        }

        WP_CLI::success((string)wp_json_encode($shop, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
