<?php

namespace App\Interfaces;

use App\Models\Order;

interface PaymentMethodInterface
{
    public function getCode(): string;

    public function initialOrderStatus(): string;

    public function validateAmount(int $total): void;

    public function onOrderCompleted(Order $order): void;

    public function onOrderCancelled(Order $order): void;

    public function canBeMarkedPaidByGateway(): bool;

    public function usesInstantWalletEscrow(): bool;

    public function initialEscrowStatus(): string;
}
