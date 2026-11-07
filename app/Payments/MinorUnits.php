<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use InvalidArgumentException;

/**
 * Decimal amounts ↔ minor units of the currency (digits from GET /v1/currencies), HALF_UP, without float arithmetic.
 */
final class MinorUnits
{
    public static function fromDecimal(string|int|float $amount, int $decimals): int
    {
        // WooCommerce keeps totals as decimal strings; a float is formatted with enough digits first.
        $value = is_float($amount) ? sprintf('%.12F', $amount) : trim((string)$amount);

        if (preg_match('/^(\d*)(?:\.(\d*))?$/', $value, $matches) !== 1 || ($matches[1] === '' && ($matches[2] ?? '') === '')) {
            throw new InvalidArgumentException(sprintf('Invalid amount "%s".', esc_html($value)));
        }

        $fraction = str_pad($matches[2] ?? '', $decimals + 1, '0');
        $units = (int)(($matches[1] === '' ? '0' : $matches[1]) . substr($fraction, 0, $decimals));

        return $fraction[$decimals] >= '5' ? $units + 1 : $units;
    }

    public static function toDecimal(int $units, int $decimals): string
    {
        if ($decimals === 0) {
            return (string)$units;
        }

        $digits = str_pad((string)abs($units), $decimals + 1, '0', STR_PAD_LEFT);

        return ($units < 0 ? '-' : '') . substr($digits, 0, -$decimals) . '.' . substr($digits, -$decimals);
    }
}
