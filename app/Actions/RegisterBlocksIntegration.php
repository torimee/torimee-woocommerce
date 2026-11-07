<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Actions;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use Torimee\WooCommerce\Gateway\BlocksIntegration;

final class RegisterBlocksIntegration extends Action
{
    public string $hook = 'woocommerce_blocks_payment_method_type_registration';

    public function handle(PaymentMethodRegistry $registry): void
    {
        $registry->register(new BlocksIntegration());
    }
}
