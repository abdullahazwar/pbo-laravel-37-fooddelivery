<?php

namespace App\Domain\Payment;

use App\Models\Order;
use App\Models\Payment;

class WalletEscrowPayment extends AbstractPaymentMethod
{
    public function initialOrderStatus(): string
    {
        return Order::STATUS_PENDING_PAYMENT;
    }

    public function canBeMarkedPaidByGateway(): bool
    {
        return false;
    }

    public function usesInstantWalletEscrow(): bool
    {
        return true;
    }

    public function onOrderCancelled(Order $order): void
    {
        if ($order->payment?->status === Payment::STATUS_PAID) {
            $order->payment->update(['status' => Payment::STATUS_REFUNDED]);

            return;
        }

        parent::onOrderCancelled($order);
    }
}
