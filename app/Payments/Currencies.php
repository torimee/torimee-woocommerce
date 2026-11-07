<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\ApiException;
use Torimee\WooCommerce\Api\Client;

/**
 * Currencies accepted by the shop's gateways in Torimee (GET /v1/currencies), cached in a transient.
 * Cleared when the gateway settings are saved (TorimeeGateway::process_admin_options()).
 */
final readonly class Currencies
{
    private const string TRANSIENT = 'torimee_currencies';

    private const int TTL_SECONDS = HOUR_IN_SECONDS;

    /** After a failed request: don't ask Torimee on every checkout render. */
    private const int RETRY_SECONDS = MINUTE_IN_SECONDS;

    public function __construct(private Client $client)
    {
    }

    /**
     * @param bool $retry Ask Torimee again when the last request failed (payments, refunds), not only after RETRY_SECONDS.
     * @return array<string, int>|null Code => minor unit digits; null when Torimee could not be asked.
     */
    public function all(bool $retry = false): ?array
    {
        $cached = get_transient(self::TRANSIENT);

        if (is_array($cached) && is_array($cached['currencies'] ?? null)) {
            return self::decimalsByCode($cached['currencies']);
        }

        if (is_array($cached) && !$retry) {
            return null;
        }

        try {
            $currencies = $this->client->currencies();
        } catch (ApiException) {
            set_transient(self::TRANSIENT, ['currencies' => null], self::RETRY_SECONDS);

            return null;
        }

        set_transient(self::TRANSIENT, ['currencies' => $currencies], self::TTL_SECONDS);

        return $currencies;
    }

    /**
     * Minor unit digits for a payment or refund amount.
     *
     * @throws ApiException Torimee unreachable, or the currency is not accepted by the shop's gateways.
     */
    public function decimals(string $currency): int
    {
        $all = $this->all(retry: true) ?? throw ApiException::connection('Torimee could not be reached for the shop currencies.');

        return $all[$currency] ?? throw ApiException::unsupportedCurrency(esc_html($currency));
    }

    /** Null when unknown (Torimee unreachable). */
    public function supports(string $currency): ?bool
    {
        $all = $this->all();

        return $all === null ? null : array_key_exists($currency, $all);
    }

    public static function forget(): void
    {
        delete_transient(self::TRANSIENT);
    }

    /**
     * @param array<mixed> $cached
     * @return array<string, int>
     */
    private static function decimalsByCode(array $cached): array
    {
        $currencies = [];

        foreach ($cached as $code => $decimals) {
            if (is_string($code) && is_int($decimals)) {
                $currencies[$code] = $decimals;
            }
        }

        return $currencies;
    }
}
