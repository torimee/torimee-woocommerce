<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

use RuntimeException;

/**
 * Torimee error `{ "error": { "type", "code", "message", "param", … } }`, or a connection / response problem (status 0).
 */
final class ApiException extends RuntimeException
{
    /**
     * @param array<mixed> $error The whole error object (e.g. decline_code, payment_id for payment_declined).
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $type,
        public readonly string $errorCode,
        public readonly ?string $param = null,
        public readonly array $error = [],
    ) {
        parent::__construct($message);
    }

    public static function connection(string $message): self
    {
        return new self($message, 0, 'connection_error', 'connection_failed');
    }

    public static function invalidResponse(int $status, string $message = 'Unexpected response from Torimee.'): self
    {
        return new self($message, $status, 'api_error', 'invalid_response');
    }

    public static function unsupportedCurrency(string $currency): self
    {
        return new self("Torimee does not accept {$currency} for this shop.", 0, 'invalid_request_error', 'currency_unsupported', 'currency');
    }

    public static function fromResponse(int $status, mixed $body): self
    {
        $error = is_array($body) && is_array($body['error'] ?? null) ? $body['error'] : [];
        $string = static fn (string $key): ?string => is_string($error[$key] ?? null) ? $error[$key] : null;

        return new self(
            $string('message') ?? "Torimee responded with HTTP {$status}.",
            $status,
            $string('type') ?? 'api_error',
            $string('code') ?? 'http_' . $status,
            $string('param'),
            $error,
        );
    }

    public function isDecline(): bool
    {
        return $this->errorCode === 'payment_declined';
    }

    public function declineCode(): ?string
    {
        return is_string($this->error['decline_code'] ?? null) ? $this->error['decline_code'] : null;
    }
}
