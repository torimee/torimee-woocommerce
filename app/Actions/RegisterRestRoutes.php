<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Torimee\WooCommerce\Plugin;

final class RegisterRestRoutes extends Action
{
    public string $hook = 'rest_api_init';

    public int $acceptedArgs = 0;

    public function handle(): void
    {
        foreach (Plugin::REST_API_ROUTES as $class) {
            $route = new $class();

            register_rest_route($route->namespace, '/' . $route->route, [
                'methods' => $route->methods,
                'callback' => $route->handle(...),
                'permission_callback' => $route->permission(...),
            ]);
        }
    }
}
