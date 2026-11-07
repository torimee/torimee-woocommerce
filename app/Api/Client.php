<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

use Torimee\WooCommerce\Gateway\Settings;
use Torimee\WooCommerce\Support\Logger;
use UnexpectedValueException;

/**
 * Torimee plugin API (/v1): requests name the shop key (X-Torimee-Key) and are signed (ShopSignature), Idempotency-Key
 * on POST, responses unwrapped from `data`.
 */
final readonly class Client
{
    private const float TIMEOUT_SECONDS = 15.0;

    public function __construct(
        private string $baseUrl,
        private string $secret,
        private string $shopDomain,
    ) {
    }

    public static function fromSettings(?Settings $settings = null): self
    {
        $settings ??= Settings::load();

        return new self($settings->apiUrl, $settings->secret, ShopDomain::current());
    }

    /**
     * @return array<mixed> id, name, domain, platform, environment (live|sandbox), sandbox ({id, name}|null), currencies.
     */
    public function shop(): array
    {
        return $this->request('GET', '/v1/shop');
    }

    /**
     * @return array<string, int> Currency code => minor unit digits.
     */
    public function currencies(): array
    {
        $currencies = [];

        foreach ($this->request('GET', '/v1/currencies') as $currency) {
            if (is_array($currency) && is_string($currency['code'] ?? null) && is_int($currency['decimals'] ?? null)) {
                $currencies[$currency['code']] = $currency['decimals'];
            }
        }

        return $currencies;
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function createPayment(array $payload, string $idempotencyKey): Payment
    {
        return $this->toPayment(fn (): array => $this->request('POST', '/v1/payments', $payload, $idempotencyKey));
    }

    public function payment(string $id): Payment
    {
        return $this->toPayment(fn (): array => $this->request('GET', '/v1/payments/' . rawurlencode($id)));
    }

    public function cancelPayment(string $id, string $idempotencyKey): Payment
    {
        return $this->toPayment(fn (): array => $this->request('POST', '/v1/payments/' . rawurlencode($id) . '/cancel', [], $idempotencyKey));
    }

    /**
     * @param array{amount?: int, reason?: string} $payload
     */
    public function createRefund(string $paymentId, array $payload, string $idempotencyKey): Refund
    {
        return $this->toRefund(fn (): array => $this->request('POST', '/v1/payments/' . rawurlencode($paymentId) . '/refunds', $payload, $idempotencyKey));
    }

    public function refund(string $id): Refund
    {
        return $this->toRefund(fn (): array => $this->request('GET', '/v1/refunds/' . rawurlencode($id)));
    }

    /**
     * @param callable(): array<mixed> $request
     */
    private function toPayment(callable $request): Payment
    {
        try {
            return Payment::fromArray($request());
        } catch (UnexpectedValueException $exception) {
            throw ApiException::invalidResponse(200, esc_html($exception->getMessage()));
        }
    }

    /**
     * @param callable(): array<mixed> $request
     */
    private function toRefund(callable $request): Refund
    {
        try {
            return Refund::fromArray($request());
        } catch (UnexpectedValueException $exception) {
            throw ApiException::invalidResponse(200, esc_html($exception->getMessage()));
        }
    }

    /**
     * @param array<mixed>|null $payload
     * @return array<mixed> The response's `data`.
     */
    private function request(string $method, string $path, ?array $payload = null, ?string $idempotencyKey = null): array
    {
        $url = $this->baseUrl . $path;
        // Signed and sent as the very same bytes.
        $body = $payload === null ? '' : (string)wp_json_encode($payload === [] ? new \stdClass() : $payload);
        $timestamp = (string)time();
        // Torimee answers 401 to anything else; refused here without a request.
        $key = ShopSignature::keyOf($this->secret) ?? throw new ApiException(
            esc_html__('The saved secret is not a Torimee shop secret (tms_live_… or tms_test_…).', 'torimee'),
            401,
            'authentication_error',
            'invalid_secret',
        );

        $headers = [
            'Accept' => 'application/json',
            'User-Agent' => 'Torimee-WooCommerce/' . TORIMEE_VERSION,
            'X-Torimee-Key' => $key,
            'X-Torimee-Shop' => $this->shopDomain,
            'X-Torimee-Timestamp' => $timestamp,
            'X-Torimee-Signature' => ShopSignature::sign($this->secret, $timestamp, $method, ShopSignature::uriOf($url), $body),
        ];

        if ($body !== '') {
            $headers['Content-Type'] = 'application/json';
        }

        if ($idempotencyKey !== null) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        $args = ['method' => $method, 'headers' => $headers, 'timeout' => self::TIMEOUT_SECONDS, 'redirection' => 0];

        if ($body !== '') {
            $args['body'] = $body;
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            Logger::error("Torimee {$method} {$path}: " . $response->get_error_message());

            throw ApiException::connection(esc_html($response->get_error_message()));
        }

        $status = (int)wp_remote_retrieve_response_code($response);
        $decoded = json_decode(wp_remote_retrieve_body($response), true);

        Logger::debug("Torimee {$method} {$path}: HTTP {$status}");

        if ($status >= 400) {
            $exception = ApiException::fromResponse($status, $decoded);
            Logger::error("Torimee {$method} {$path}: HTTP {$status} {$exception->errorCode}");

            throw $exception;
        }

        if (!is_array($decoded) || !is_array($decoded['data'] ?? null)) {
            throw ApiException::invalidResponse((int)$status);
        }

        return $decoded['data'];
    }
}
