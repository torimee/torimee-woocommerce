<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

use Torimee\WooCommerce\Support\Arr;
use UnexpectedValueException;

/**
 * App\Http\Resources\V1\RefundResource in Torimee (the fields the plugin uses).
 */
final readonly class Refund
{
    public function __construct(
        public string $id,
        public string $paymentId,
        public RefundStatus $status,
        public int $amount,
        public string $currency,
        public ?string $errorCode,
        public Payment $payment,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $status = RefundStatus::tryFrom(Arr::string($data, 'status'))
            ?? throw new UnexpectedValueException('Unknown refund status.');

        return new self(
            id: Arr::string($data, 'id'),
            paymentId: Arr::string($data, 'payment_id'),
            status: $status,
            amount: Arr::int($data, 'amount'),
            currency: Arr::string($data, 'currency'),
            errorCode: Arr::nullableString($data, 'error_code'),
            payment: Payment::fromArray(Arr::array($data, 'payment')),
        );
    }
}
