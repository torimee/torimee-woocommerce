<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

/**
 * HPOS (orders only through the WC_Order API) and the block checkout.
 */
final class DeclareCompatibility extends Action
{
    public string $hook = 'before_woocommerce_init';

    public int $acceptedArgs = 0;

    public function handle(): void
    {
        if (class_exists(FeaturesUtil::class)) {
            FeaturesUtil::declare_compatibility('custom_order_tables', TORIMEE_FILE, true);
            FeaturesUtil::declare_compatibility('cart_checkout_blocks', TORIMEE_FILE, true);
        }
    }
}
