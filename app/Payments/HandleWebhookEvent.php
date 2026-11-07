<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use Torimee\WooCommerce\Api\Payment;
use Torimee\WooCommerce\Api\Refund;
use Torimee\WooCommerce\Support\Arr;
use Torimee\WooCommerce\Support\Logger;
use UnexpectedValueException;
use WC_Order;

/**
 * A verified Torimee webhook `{ id, type, created_at, data }` (App\Listeners\NotifyShop in Torimee).
 * Returns what happened; exceptions mean "retry later" (5xx to Torimee).
 */
final readonly class HandleWebhookEvent
{
    public function __construct(
        private ApplyPaymentState $applyPaymentState,
        private RecordRefundOutcome $recordRefundOutcome,
        private Currencies $currencies,
    ) {
    }

    /**
     * @param array<mixed> $event
     * @return 'processed'|'duplicate'|'ignored'
     */
    public function handle(array $event): string
    {
        $eventId = Arr::string($event, 'id');
        $type = Arr::string($event, 'type');
        $data = Arr::array($event, 'data');

        $refund = str_starts_with($type, 'refund.') ? Refund::fromArray($data) : null;
        $payment = $refund !== null ? $refund->payment : Payment::fromArray($data);

        $order = wc_get_order((int)$payment->externalOrderId);

        if (!$order instanceof WC_Order || !in_array($payment->id, OrderMeta::paymentIds($order), true)) {
            Logger::error("Webhook {$eventId} ({$type}) for an unknown payment {$payment->id}.");

            return 'ignored';
        }

        if (OrderMeta::hasEvent($order, $eventId)) {
            return 'duplicate';
        }

        match (true) {
            $refund !== null => $this->recordRefundOutcome->handle($order, $refund, $this->currencies->decimals($refund->currency)),
            str_starts_with($type, 'payment.') => $this->applyPaymentState->handle($order, $payment),
            default => throw new UnexpectedValueException(sprintf('Unknown event type "%s".', esc_html($type))),
        };

        OrderMeta::addEvent($order, $eventId);
        $order->save();

        return 'processed';
    }
}
