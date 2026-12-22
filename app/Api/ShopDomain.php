<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

/**
 * The shop is identified in Torimee by its domain (X-Torimee-Shop), normalized like Shop::normalizeDomain() there.
 */
final class ShopDomain
{
    /** A host name with a dot, or localhost (Shop::DOMAIN_PATTERN in Torimee): test accounts often serve local shops. */
    private const string PATTERN = '/^(localhost|(?=.{1,253}$)([a-z0-9-]{1,63}\.)+[a-z0-9-]{2,63})$/';

    /**
     * Lowercase host without scheme, port, path or trailing dot; IDN as punycode. Null when it is not a host name.
     */
    public static function normalize(string $value): ?string
    {
        $value = mb_strtolower(trim($value));
        $host = wp_parse_url(str_contains($value, '://') ? $value : "http://{$value}", PHP_URL_HOST);

        if (!is_string($host) || $host === '') {
            return null;
        }

        $host = rtrim($host, '.');

        // Without ext-intl only ASCII domains pass the pattern.
        if (function_exists('idn_to_ascii')) {
            $host = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        }

        return is_string($host) && preg_match(self::PATTERN, $host) === 1 ? $host : null;
    }

    public static function current(): string
    {
        return self::normalize(home_url()) ?? '';
    }
}
