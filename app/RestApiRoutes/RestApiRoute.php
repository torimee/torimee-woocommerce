<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\RestApiRoutes;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * One class = one wp-json route; registered in Plugin::REST_API_ROUTES.
 */
abstract class RestApiRoute
{
    /** @var non-falsy-string */
    public string $namespace = 'torimee/v1';

    public string $route;

    public string $methods;

    /**
     * @param WP_REST_Request<array<string, mixed>> $request
     */
    abstract public function handle(WP_REST_Request $request): WP_REST_Response|WP_Error;

    /**
     * @param WP_REST_Request<array<string, mixed>> $request
     */
    abstract public function permission(WP_REST_Request $request): bool|WP_Error;
}
