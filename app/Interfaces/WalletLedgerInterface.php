<?php

namespace App\Interfaces;

use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;

interface WalletLedgerInterface
{
    public function getOrCreateUserWallet(User $user): Wallet;

    public function getOrCreateSystemWallet(string $systemKey): Wallet;

    public function topUp(User $user, int $amount, string $description, ?int $actorId = null): Wallet;

    public function holdEscrowFromWallet(Order $order, User $customer): void;

    public function holdEscrowFromExternalPayment(Order $order, string $gatewayReference): void;

    public function settleCompletedOrder(Order $order): void;

    public function refundOrderToCustomer(Order $order, string $reason, ?int $actorId = null): void;

    public function withdraw(User $user, int $amount, string $bankName, string $accountNumber, string $accountHolder): Withdrawal;
}
