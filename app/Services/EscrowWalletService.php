<?php

namespace App\Services;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\PaymentException;
use App\Interfaces\WalletLedgerInterface;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedger;
use App\Models\Withdrawal;
use App\Traits\FormatsRupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EscrowWalletService implements WalletLedgerInterface
{
    use FormatsRupiah;

    public function getOrCreateUserWallet(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0]
        );
    }

    public function getOrCreateSystemWallet(string $systemKey): Wallet
    {
        return Wallet::firstOrCreate(
            ['system_key' => $systemKey],
            ['balance' => 0]
        );
    }

    public function topUp(User $user, int $amount, string $description = 'Top-up Saldo AntarPay', ?int $actorId = null): Wallet
    {
        if ($amount <= 0) {
            throw new PaymentException('Nominal top-up harus lebih besar dari Rp 0.');
        }

        return DB::transaction(function () use ($user, $amount, $description, $actorId): Wallet {
            $wallet = $this->getOrCreateUserWallet($user);
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            $journalId = $this->newJournalId();
            $this->postEntry(
                $locked,
                $journalId,
                null,
                WalletLedger::DIRECTION_CREDIT,
                WalletLedger::TYPE_TOPUP,
                $amount,
                $description,
                $actorId ?? $user->id
            );

            return $locked->fresh();
        });
    }

    public function holdEscrowFromWallet(Order $order, User $customer): void
    {
        DB::transaction(function () use ($order, $customer): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($lockedOrder->escrow_status === Order::ESCROW_HELD) {
                return;
            }

            $customerWallet = $this->getOrCreateUserWallet($customer);
            $escrowWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);

            $wallets = $this->lockWalletsInOrder([$customerWallet->id, $escrowWallet->id]);
            $lockedCustomer = $wallets[$customerWallet->id];
            $lockedEscrow = $wallets[$escrowWallet->id];

            $amount = (int) $lockedOrder->total_price;
            if ($lockedCustomer->balance < $amount) {
                throw new InsufficientBalanceException(
                    'Saldo AntarPay tidak mencukupi (Saldo: '.$this->formatRupiah($lockedCustomer->balance).', Tagihan: '.$this->formatRupiah($amount).').'
                );
            }

            $journalId = $this->newJournalId();
            if ($amount > 0) {
                $this->postEntry(
                    $lockedCustomer,
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_DEBIT,
                    WalletLedger::TYPE_ESCROW_HOLD,
                    $amount,
                    "Penahanan dana Escrow pesanan #{$lockedOrder->order_code}",
                    $customer->id
                );

                $this->postEntry(
                    $lockedEscrow,
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_ESCROW_HOLD,
                    $amount,
                    "Dana ditahan di Escrow untuk #{$lockedOrder->order_code}",
                    $customer->id
                );
            }

            $lockedOrder->update(['escrow_status' => Order::ESCROW_HELD]);
        });
    }

    public function holdEscrowFromExternalPayment(Order $order, string $gatewayReference): void
    {
        DB::transaction(function () use ($order, $gatewayReference): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->with('customer')->firstOrFail();
            if ($lockedOrder->escrow_status === Order::ESCROW_HELD) {
                return;
            }

            $customerWallet = $this->getOrCreateUserWallet($lockedOrder->customer);
            $escrowWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);

            $wallets = $this->lockWalletsInOrder([$customerWallet->id, $escrowWallet->id]);
            $lockedCustomer = $wallets[$customerWallet->id];
            $lockedEscrow = $wallets[$escrowWallet->id];

            $amount = (int) $lockedOrder->total_price;
            $journalId = $this->newJournalId();

            if ($amount > 0) {
                // 1. Record gateway inflow into customer ledger
                $this->postEntry(
                    $lockedCustomer,
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_TOPUP,
                    $amount,
                    "Pembayaran masuk ({$gatewayReference}) untuk #{$lockedOrder->order_code}",
                    $lockedOrder->customer_id
                );

                // 2. Immediately lock funds into Platform Escrow
                $this->postEntry(
                    $lockedCustomer,
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_DEBIT,
                    WalletLedger::TYPE_ESCROW_HOLD,
                    $amount,
                    "Penahanan dana Escrow pesanan #{$lockedOrder->order_code}",
                    $lockedOrder->customer_id
                );

                $this->postEntry(
                    $lockedEscrow,
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_ESCROW_HOLD,
                    $amount,
                    "Dana ditahan di Escrow ({$gatewayReference}) untuk #{$lockedOrder->order_code}",
                    $lockedOrder->customer_id
                );
            }

            $lockedOrder->update(['escrow_status' => Order::ESCROW_HELD]);
        });
    }

    public function settleCompletedOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->with(['restaurant.owner', 'courier', 'customer', 'payment'])
                ->firstOrFail();

            if ($lockedOrder->settled_at !== null || $lockedOrder->escrow_status === Order::ESCROW_SETTLED) {
                return;
            }

            // If COD was not held in escrow upfront, capture cash payment into escrow first so ledger double-entry balances
            if ($lockedOrder->escrow_status !== Order::ESCROW_HELD) {
                $this->holdEscrowFromExternalPayment($lockedOrder, 'COD-CASH-'.$lockedOrder->order_code);
                $lockedOrder->refresh();
            }

            $escrowWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);
            $revenueWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_REVENUE);
            $merchantWallet = $this->getOrCreateUserWallet($lockedOrder->restaurant->owner);
            $courierWallet = $lockedOrder->courier ? $this->getOrCreateUserWallet($lockedOrder->courier) : null;

            $walletIds = array_filter([
                $escrowWallet->id,
                $revenueWallet->id,
                $merchantWallet->id,
                $courierWallet?->id,
            ]);
            $wallets = $this->lockWalletsInOrder($walletIds);

            $totalHeld = (int) $lockedOrder->total_price;
            $merchantCommission = (int) $lockedOrder->merchant_commission;
            $driverCommission = (int) $lockedOrder->driver_commission;

            // Split Settlement Formula (Requirement 5):
            // 1. Saldo Resto += (subtotal menu - komisi resto)
            // 2. Saldo Kurir += (ongkir + tip - komisi driver)
            // 3. Saldo Platform += (komisi resto + komisi driver + biaya layanan) [- subsidi promo platform]
            $merchantNet = max(0, (int) $lockedOrder->subtotal - $merchantCommission);
            $courierNet = max(0, (int) $lockedOrder->delivery_fee + (int) $lockedOrder->tip_amount - $driverCommission);
            $platformGross = $merchantCommission + $driverCommission + (int) $lockedOrder->service_fee;
            $promoSubsidy = (int) $lockedOrder->discount_amount;

            $journalId = $this->newJournalId();

            if ($totalHeld > 0) {
                $this->postEntry(
                    $wallets[$escrowWallet->id],
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_DEBIT,
                    WalletLedger::TYPE_ESCROW_RELEASE,
                    $totalHeld,
                    "Pelepasan dana Escrow split settlement #{$lockedOrder->order_code}",
                    $lockedOrder->courier_id
                );
            }

            if ($merchantNet > 0) {
                $this->postEntry(
                    $wallets[$merchantWallet->id],
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_MERCHANT_PAYOUT,
                    $merchantNet,
                    "Settlement penjualan #{$lockedOrder->order_code} (Subtotal - Komisi Resto)",
                    $lockedOrder->courier_id
                );
            }

            if ($courierWallet && $courierNet > 0) {
                $this->postEntry(
                    $wallets[$courierWallet->id],
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_COURIER_PAYOUT,
                    $courierNet,
                    "Pendapatan antar #{$lockedOrder->order_code} (Ongkir + Tip - Komisi Driver)",
                    $lockedOrder->courier_id
                );
            }

            if ($platformGross > 0) {
                $this->postEntry(
                    $wallets[$revenueWallet->id],
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_CREDIT,
                    WalletLedger::TYPE_PLATFORM_COMMISSION,
                    $platformGross,
                    "Pendapatan platform #{$lockedOrder->order_code} (Komisi Resto + Driver + Biaya Layanan)",
                    $lockedOrder->courier_id
                );
            }

            if ($promoSubsidy > 0) {
                $this->postEntry(
                    $wallets[$revenueWallet->id],
                    $journalId,
                    $lockedOrder->id,
                    WalletLedger::DIRECTION_DEBIT,
                    WalletLedger::TYPE_PROMO_SUBSIDY,
                    $promoSubsidy,
                    "Subsidi voucher promo ({$lockedOrder->voucher_code}) #{$lockedOrder->order_code}",
                    $lockedOrder->courier_id
                );
            }

            $lockedOrder->update([
                'escrow_status' => Order::ESCROW_SETTLED,
                'settled_at' => now(),
            ]);
        });
    }

    public function refundOrderToCustomer(Order $order, string $reason, ?int $actorId = null): void
    {
        DB::transaction(function () use ($order, $reason, $actorId): void {
            $lockedOrder = Order::whereKey($order->id)
                ->lockForUpdate()
                ->with(['customer', 'restaurant.owner', 'courier', 'payment'])
                ->firstOrFail();

            if ($lockedOrder->escrow_status === Order::ESCROW_REFUNDED) {
                return;
            }

            $amount = (int) $lockedOrder->total_price;
            $journalId = $this->newJournalId();

            if ($lockedOrder->escrow_status === Order::ESCROW_HELD) {
                $customerWallet = $this->getOrCreateUserWallet($lockedOrder->customer);
                $escrowWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_ESCROW);
                $wallets = $this->lockWalletsInOrder([$customerWallet->id, $escrowWallet->id]);

                if ($amount > 0) {
                    $this->postEntry(
                        $wallets[$escrowWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_DEBIT,
                        WalletLedger::TYPE_ESCROW_REFUND,
                        $amount,
                        "Pengembalian dana Escrow #{$lockedOrder->order_code}: {$reason}",
                        $actorId
                    );

                    $this->postEntry(
                        $wallets[$customerWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_CREDIT,
                        WalletLedger::TYPE_ESCROW_REFUND,
                        $amount,
                        "Refund pesanan #{$lockedOrder->order_code}: {$reason}",
                        $actorId
                    );
                }

                $lockedOrder->update(['escrow_status' => Order::ESCROW_REFUNDED]);
                $lockedOrder->payment?->update(['status' => Payment::STATUS_REFUNDED]);

                return;
            }

            if ($lockedOrder->escrow_status === Order::ESCROW_SETTLED) {
                // Dispute refund after completion: atomic reversal of split settlement back to Customer Wallet
                $customerWallet = $this->getOrCreateUserWallet($lockedOrder->customer);
                $revenueWallet = $this->getOrCreateSystemWallet(Wallet::SYSTEM_REVENUE);
                $merchantWallet = $this->getOrCreateUserWallet($lockedOrder->restaurant->owner);
                $courierWallet = $lockedOrder->courier ? $this->getOrCreateUserWallet($lockedOrder->courier) : null;

                $walletIds = array_filter([
                    $customerWallet->id,
                    $revenueWallet->id,
                    $merchantWallet->id,
                    $courierWallet?->id,
                ]);
                $wallets = $this->lockWalletsInOrder($walletIds);

                $merchantNet = max(0, (int) $lockedOrder->subtotal - (int) $lockedOrder->merchant_commission);
                $courierNet = max(0, (int) $lockedOrder->delivery_fee + (int) $lockedOrder->tip_amount - (int) $lockedOrder->driver_commission);
                $platformNet = (int) $lockedOrder->merchant_commission + (int) $lockedOrder->driver_commission + (int) $lockedOrder->service_fee - (int) $lockedOrder->discount_amount;

                if ($merchantNet > 0) {
                    $this->postEntry(
                        $wallets[$merchantWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_DEBIT,
                        WalletLedger::TYPE_DISPUTE_CLAWBACK,
                        $merchantNet,
                        "Reversal dispute #{$lockedOrder->order_code}: {$reason}",
                        $actorId
                    );
                }

                if ($courierWallet && $courierNet > 0) {
                    $this->postEntry(
                        $wallets[$courierWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_DEBIT,
                        WalletLedger::TYPE_DISPUTE_CLAWBACK,
                        $courierNet,
                        "Reversal dispute #{$lockedOrder->order_code}: {$reason}",
                        $actorId
                    );
                }

                if ($platformNet > 0) {
                    $this->postEntry(
                        $wallets[$revenueWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_DEBIT,
                        WalletLedger::TYPE_DISPUTE_CLAWBACK,
                        $platformNet,
                        "Reversal komisi dispute #{$lockedOrder->order_code}",
                        $actorId
                    );
                } elseif ($platformNet < 0) {
                    $this->postEntry(
                        $wallets[$revenueWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_CREDIT,
                        WalletLedger::TYPE_DISPUTE_CLAWBACK,
                        abs($platformNet),
                        "Pemulihan subsidi promo dispute #{$lockedOrder->order_code}",
                        $actorId
                    );
                }

                if ($amount > 0) {
                    $this->postEntry(
                        $wallets[$customerWallet->id],
                        $journalId,
                        $lockedOrder->id,
                        WalletLedger::DIRECTION_CREDIT,
                        WalletLedger::TYPE_ESCROW_REFUND,
                        $amount,
                        "Refund dispute disetujui Admin #{$lockedOrder->order_code}: {$reason}",
                        $actorId
                    );
                }

                $lockedOrder->update(['escrow_status' => Order::ESCROW_REFUNDED]);
                $lockedOrder->payment?->update(['status' => Payment::STATUS_REFUNDED]);
            }
        });
    }

    public function withdraw(
        User $user,
        int $amount,
        string $bankName,
        string $accountNumber,
        string $accountHolder
    ): Withdrawal {
        if ($amount < 10000) {
            throw new PaymentException('Nominal penarikan minimal Rp 10.000.');
        }

        return DB::transaction(function () use ($user, $amount, $bankName, $accountNumber, $accountHolder): Withdrawal {
            $wallet = $this->getOrCreateUserWallet($user);
            $locked = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();

            if ($locked->balance < $amount) {
                throw new InsufficientBalanceException(
                    'Saldo dompet tidak mencukupi untuk penarikan (Saldo: '.$this->formatRupiah($locked->balance).').'
                );
            }

            $ref = 'WD-'.strtoupper(Str::random(8));
            $journalId = $this->newJournalId();

            $this->postEntry(
                $locked,
                $journalId,
                null,
                WalletLedger::DIRECTION_DEBIT,
                WalletLedger::TYPE_WITHDRAWAL,
                $amount,
                "Penarikan saldo ({$ref}) ke {$bankName} {$accountNumber}",
                $user->id
            );

            return Withdrawal::create([
                'wallet_id' => $locked->id,
                'user_id' => $user->id,
                'amount' => $amount,
                'bank_name' => $bankName,
                'account_number' => $accountNumber,
                'account_holder' => $accountHolder,
                'status' => 'COMPLETED',
                'reference_code' => $ref,
            ]);
        });
    }

    /**
     * @param  array<int>  $walletIds
     * @return array<int, Wallet>
     */
    private function lockWalletsInOrder(array $walletIds): array
    {
        $uniqueIds = array_values(array_unique($walletIds));
        sort($uniqueIds);

        return Wallet::whereIn('id', $uniqueIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id')
            ->all();
    }

    private function postEntry(
        Wallet $lockedWallet,
        string $journalId,
        ?int $orderId,
        string $direction,
        string $entryType,
        int $amount,
        string $description,
        ?int $actorId = null
    ): WalletLedger {
        $before = (int) $lockedWallet->balance;
        $after = $direction === WalletLedger::DIRECTION_CREDIT
            ? $before + $amount
            : $before - $amount;

        $lockedWallet->update(['balance' => $after]);

        return WalletLedger::create([
            'journal_id' => $journalId,
            'wallet_id' => $lockedWallet->id,
            'order_id' => $orderId,
            'direction' => $direction,
            'entry_type' => $entryType,
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
            'description' => $description,
            'actor_id' => $actorId,
            'created_at' => now(),
        ]);
    }

    private function newJournalId(): string
    {
        return 'JRN-'.strtoupper(Str::random(10));
    }
}
