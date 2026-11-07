<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Support;

use UnexpectedValueException;

/**
 * Typed reads from decoded JSON (API responses, webhook payloads).
 */
final class Arr
{
    /**
     * @param array<mixed> $data
     */
    public static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (!is_string($value)) {
            throw new UnexpectedValueException(sprintf('Expected string at "%s".', esc_html($key)));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     */
    public static function nullableString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<mixed> $data
     */
    public static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? null;

        if (!is_int($value)) {
            throw new UnexpectedValueException(sprintf('Expected integer at "%s".', esc_html($key)));
        }

        return $value;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function array(array $data, string $key): array
    {
        $value = $data[$key] ?? null;

        if (!is_array($value)) {
            throw new UnexpectedValueException(sprintf('Expected object at "%s".', esc_html($key)));
        }

        return $value;
    }
}
