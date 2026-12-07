<?php

namespace App\Domain\Order;

use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;

final class OrderStateMachine
{
    private const TRANSITIONS = [
        Order::STATUS_PENDING_PAYMENT => [
            Order::STATUS_PAID,
            Order::STATUS_CANCELLED_BY_USER,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_PAID => [
            Order::STATUS_WAITING_MERCHANT,
            Order::STATUS_CANCELLED_BY_USER,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_WAITING_MERCHANT => [
            Order::STATUS_PREPARING,
            Order::STATUS_CANCELLED_BY_USER,
            Order::STATUS_CANCELLED_BY_MERCHANT,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_PREPARING => [
            Order::STATUS_SEARCHING_DRIVER,
            Order::STATUS_CANCELLED_BY_MERCHANT,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_SEARCHING_DRIVER => [
            Order::STATUS_DRIVER_ASSIGNED,
            Order::STATUS_CANCELLED_BY_MERCHANT,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_DRIVER_ASSIGNED => [
            Order::STATUS_ARRIVED_AT_MERCHANT,
            Order::STATUS_SEARCHING_DRIVER,
            Order::STATUS_DISPUTED,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_ARRIVED_AT_MERCHANT => [
            Order::STATUS_READY_FOR_PICKUP,
            Order::STATUS_DISPUTED,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_READY_FOR_PICKUP => [
            Order::STATUS_ON_DELIVERY,
            Order::STATUS_DISPUTED,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_ON_DELIVERY => [
            Order::STATUS_ARRIVED_AT_CUSTOMER,
            Order::STATUS_DISPUTED,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_ARRIVED_AT_CUSTOMER => [
            Order::STATUS_COMPLETED,
            Order::STATUS_DISPUTED,
            Order::STATUS_CANCELLED_BY_SYSTEM,
        ],
        Order::STATUS_COMPLETED => [
            Order::STATUS_DISPUTED,
        ],
        Order::STATUS_DISPUTED => [
            Order::STATUS_REFUNDED,
            Order::STATUS_COMPLETED,
        ],
        Order::STATUS_CANCELLED_BY_USER => [],
        Order::STATUS_CANCELLED_BY_MERCHANT => [],
        Order::STATUS_CANCELLED_BY_SYSTEM => [],
        Order::STATUS_REFUNDED => [],
    ];

    public static function allStatuses(): array
    {
        return array_keys(self::TRANSITIONS);
    }

    public static function allowedTransitionsFrom(string $from): array
    {
        return self::TRANSITIONS[$from] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public static function assertTransition(string $from, string $to): void
    {
        if (! self::canTransition($from, $to)) {
            throw InvalidOrderTransitionException::make($from, $to);
        }
    }
}
