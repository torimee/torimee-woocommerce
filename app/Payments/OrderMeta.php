<?php

declare(strict_types=1);

namespace Torimee\WooCommerce\Payments;

use WC_Order;

/**
 * Torimee data on the WooCommerce order (HPOS-safe: WC_Order meta API only).
 */
final class OrderMeta
{
    /** The latest Torimee payment of the order. */
    public const string PAYMENT_ID = '_torimee_payment_id';

    /** Every Torimee payment created for the order (a retry creates a new one). */
    public const string PAYMENT_IDS = '_torimee_payment_ids';

    /** Attempt counter, part of the payment Idempotency-Key. */
    public const string ATTEMPT = '_torimee_attempt';

    /** Processed webhook event ids (idempotency). */
    public const string EVENTS = '_torimee_events';

    private const int KEPT_EVENTS = 50;

    public static function paymentId(WC_Order $order): ?string
    {
        $id = $order->get_meta(self::PAYMENT_ID);

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * @return list<string>
     */
    public static function paymentIds(WC_Order $order): array
    {
        return self::strings($order->get_meta(self::PAYMENT_IDS));
    }

    public static function addPayment(WC_Order $order, string $paymentId): void
    {
        $order->update_meta_data(self::PAYMENT_ID, $paymentId);
        $order->update_meta_data(self::PAYMENT_IDS, array_values(array_unique([...self::paymentIds($order), $paymentId])));
    }

    public static function nextAttempt(WC_Order $order): int
    {
        $current = $order->get_meta(self::ATTEMPT);
        $attempt = (is_numeric($current) ? (int)$current : 0) + 1;
        $order->update_meta_data(self::ATTEMPT, (string)$attempt);

        return $attempt;
    }

    public static function hasEvent(WC_Order $order, string $eventId): bool
    {
        return in_array($eventId, self::strings($order->get_meta(self::EVENTS)), true);
    }

    public static function addEvent(WC_Order $order, string $eventId): void
    {
        $events = [...self::strings($order->get_meta(self::EVENTS)), $eventId];
        $order->update_meta_data(self::EVENTS, array_slice($events, -self::KEPT_EVENTS));
    }

    /**
     * @return list<string>
     */
    private static function strings(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }
}
