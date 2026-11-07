<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Gateway;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Torimee\WooCommerce\Support\Assets;

/**
 * The gateway in the block checkout; the client side is resources/js/checkout (getSetting('torimee_data')).
 */
final class BlocksIntegration extends AbstractPaymentMethodType
{
    /** @var string */
    protected $name = TorimeeGateway::ID;

    public function initialize(): void
    {
        $this->settings = Settings::raw();
    }

    public function is_active(): bool
    {
        return Settings::load()->enabled;
    }

    /**
     * @return list<string>
     */
    public function get_payment_method_script_handles(): array
    {
        Assets::registerScript('torimee-checkout', 'checkout', [
            'react-jsx-runtime',
            'wc-blocks-registry',
            'wc-settings',
            'wp-element',
            'wp-html-entities',
            'wp-i18n',
        ]);

        return ['torimee-checkout'];
    }

    /**
     * @return array{title: string, description: string, supports: list<string>}
     */
    public function get_payment_method_data(): array
    {
        $settings = Settings::load();

        return [
            'title' => $settings->title,
            'description' => $settings->description,
            'supports' => TorimeeGateway::SUPPORTS,
        ];
    }
}
