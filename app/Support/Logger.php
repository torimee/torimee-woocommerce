<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Support;

use Torimee\WooCommerce\Gateway\Settings;

/**
 * WooCommerce logger with the `torimee` source (WooCommerce → Status → Logs). Never pass secrets or full customer data.
 */
final class Logger
{
    private const string SOURCE = 'torimee';

    /**
     * Only with the "Debug log" setting enabled.
     *
     * @param array<string, mixed> $context
     */
    public static function debug(string $message, array $context = []): void
    {
        if (Settings::load()->debug) {
            self::log('debug', $message, $context);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    private static function log(string $level, string $message, array $context): void
    {
        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, ['source' => self::SOURCE] + $context);
        }
    }
}
