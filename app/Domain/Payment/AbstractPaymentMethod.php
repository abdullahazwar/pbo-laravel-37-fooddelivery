<?php

namespace App\Domain\Payment;

use App\Interfaces\PaymentMethodInterface;
use App\Models\Order;
use App\Models\Payment;
use App\Traits\FormatsRupiah;

abstract class AbstractPaymentMethod implements PaymentMethodInterface
{
    use FormatsRupiah;

    public function __construct(protected readonly string $code) {}

    public function getCode(): string
    {
        return $this->code;
    }

    abstract public function initialOrderStatus(): string;

    abstract public function canBeMarkedPaidByGateway(): bool;

    public function usesInstantWalletEscrow(): bool
    {
        return false;
    }

    public function initialEscrowStatus(): string
    {
        return Order::ESCROW_PENDING;
    }

    public function validateAmount(int $total): void
    {
        // Default: no maximum amount limit
    }

    public function onOrderCompleted(Order $order): void
    {
        // Default: gateway payment already settled before preparing
    }

    public function onOrderCancelled(Order $order): void
    {
        if ($order->payment?->status === Payment::STATUS_PENDING) {
            $order->payment->update(['status' => Payment::STATUS_FAILED]);
        }
    }
}
