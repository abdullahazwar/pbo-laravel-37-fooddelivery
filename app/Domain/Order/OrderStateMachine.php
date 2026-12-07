<?php

namespace App\Domain\Order;

use App\Exceptions\InvalidOrderTransitionException;
use App\Models\Order;

final class OrderStateMachine
{
    private const TRANSITIONS = [
        Order::STATUS_PENDING_PAYMENT => [Order::STATUS_WAITING_MERCHANT, Order::STATUS_CANCELLED],
        Order::STATUS_WAITING_MERCHANT => [Order::STATUS_PREPARING, Order::STATUS_CANCELLED],
        Order::STATUS_PREPARING => [Order::STATUS_DRIVER_ASSIGNED, Order::STATUS_CANCELLED],
        Order::STATUS_DRIVER_ASSIGNED => [Order::STATUS_ON_DELIVERY],
        Order::STATUS_ON_DELIVERY => [Order::STATUS_COMPLETED],
        Order::STATUS_COMPLETED => [],
        Order::STATUS_CANCELLED => [],
    ];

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
