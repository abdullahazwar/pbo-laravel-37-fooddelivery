<?php

namespace App\Domain\Payment;

use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;

class CashOnDeliveryPayment extends AbstractPaymentMethod
{
    private const MAX_AMOUNT = 150000;

    public function getMaxAmount(): int
    {
        return self::MAX_AMOUNT;
    }

    public function initialOrderStatus(): string
    {
        return Order::STATUS_WAITING_MERCHANT;
    }

    public function canBeMarkedPaidByGateway(): bool
    {
        return false;
    }

    public function initialEscrowStatus(): string
    {
        return Order::ESCROW_COD_PENDING;
    }

    public function validateAmount(int $total): void
    {
        if ($total > self::MAX_AMOUNT) {
            throw new PaymentException(
                'Pembayaran COD maksimal '.$this->formatRupiah(self::MAX_AMOUNT).'.'
            );
        }
    }

    public function onOrderCompleted(Order $order): void
    {
        $order->payment?->update([
            'status' => Payment::STATUS_PAID,
            'paid_at' => now(),
        ]);
    }
}
