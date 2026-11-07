<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Api;

use Torimee\WooCommerce\Support\Arr;
use UnexpectedValueException;

/**
 * App\Http\Resources\V1\PaymentResource in Torimee (the fields the plugin uses).
 */
final readonly class Payment
{
    public function __construct(
        public string $id,
        public string $externalOrderId,
        public PaymentStatus $status,
        public int $amount,
        public string $currency,
        public int $refundedAmount,
        public ?string $declineCode,
        public ?string $redirectUrl,
    ) {
    }

    /**
     * @param array<mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $status = PaymentStatus::tryFrom(Arr::string($data, 'status'))
            ?? throw new UnexpectedValueException('Unknown payment status.');

        return new self(
            id: Arr::string($data, 'id'),
            externalOrderId: Arr::string($data, 'external_order_id'),
            status: $status,
            amount: Arr::int($data, 'amount'),
            currency: Arr::string($data, 'currency'),
            refundedAmount: Arr::int($data, 'refunded_amount'),
            declineCode: Arr::nullableString($data, 'decline_code'),
            redirectUrl: Arr::nullableString($data, 'redirect_url'),
        );
    }
}
