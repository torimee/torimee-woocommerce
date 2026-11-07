<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Gateway;

/**
 * Gateway settings as stored by WC_Settings_API (TorimeeGateway::init_form_fields()).
 */
final readonly class Settings
{
    public const string OPTION = 'woocommerce_torimee_settings';

    public const string DEFAULT_API_URL = 'https://api.torimee.com';

    public function __construct(
        public bool $enabled,
        public string $title,
        public string $description,
        public string $apiUrl,
        public string $secret,
        public bool $debug,
    ) {
    }

    public static function load(): self
    {
        $raw = self::raw();

        return new self(
            enabled: ($raw['enabled'] ?? 'no') === 'yes',
            title: $raw['title'] ?? '',
            description: $raw['description'] ?? '',
            apiUrl: rtrim($raw['api_url'] ?? '', '/') ?: self::DEFAULT_API_URL,
            secret: $raw['secret'] ?? '',
            debug: ($raw['debug'] ?? 'no') === 'yes',
        );
    }

    /**
     * @return array<string, string>
     */
    public static function raw(): array
    {
        $value = get_option(self::OPTION, []);

        if (!is_array($value)) {
            return [];
        }

        $settings = [];

        foreach ($value as $key => $setting) {
            if (is_string($key) && is_string($setting)) {
                $settings[$key] = $setting;
            }
        }

        return $settings;
    }

    public function isConfigured(): bool
    {
        return $this->secret !== '';
    }
}
