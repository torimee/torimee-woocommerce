<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Filters;

use Torimee\WooCommerce\Gateway\TorimeeGateway;

final class RegisterGateway extends Filter
{
    public string $hook = 'woocommerce_payment_gateways';

    /**
     * @param array<mixed> $gateways
     * @return array<mixed>
     */
    public function handle(array $gateways): array
    {
        $gateways[] = TorimeeGateway::class;

        return $gateways;
    }
}
