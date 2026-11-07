<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

/**
 * HMAC-SHA256 with the shop secret over "{timestamp}\n{METHOD}\n{path with query}\n{sha256(body)}" (hex) — the same as
 * App\Services\ShopSignature in Torimee. Signs requests to /v1 and verifies Torimee's webhooks.
 */
final class ShopSignature
{
    /** Torimee rejects requests older than this, and so do we for webhooks. */
    public const int TOLERANCE_SECONDS = 300;

    /** A shop secret: tms_{live|test}_{shop id}_{random}. */
    public const string SECRET_PATTERN = '/^(tms_(?:live|test)_[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})_[A-Za-z0-9]+$/';

    /**
     * The public part of a shop secret, sent as X-Torimee-Key: `tms_{live|test}_{shop id}` (the secret without its last
     * `_…` part). `test` = a shop of a Torimee sandbox account. Null when it is not a shop secret.
     */
    public static function keyOf(string $secret): ?string
    {
        return preg_match(self::SECRET_PATTERN, $secret, $parts) === 1 ? $parts[1] : null;
    }

    public static function isTestKey(?string $key): bool
    {
        return $key !== null && str_starts_with($key, 'tms_test_');
    }

    public static function sign(string $secret, string $timestamp, string $method, string $uri, string $body): string
    {
        return hash_hmac('sha256', implode("\n", [$timestamp, strtoupper($method), $uri, hash('sha256', $body)]), $secret);
    }

    public static function verify(
        string $secret,
        ?string $timestamp,
        ?string $signature,
        string $method,
        string $uri,
        string $body,
        ?int $now = null,
    ): bool {
        if ($secret === '' || $timestamp === null || $signature === null || !ctype_digit($timestamp)) {
            return false;
        }

        if (abs(($now ?? time()) - (int)$timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(self::sign($secret, $timestamp, $method, $uri, $body), $signature);
    }

    /** Path and query of a URL, as signed. */
    public static function uriOf(string $url): string
    {
        $path = wp_parse_url($url, PHP_URL_PATH);
        $query = wp_parse_url($url, PHP_URL_QUERY);

        return (is_string($path) && $path !== '' ? $path : '/') . (is_string($query) ? "?{$query}" : '');
    }
}
