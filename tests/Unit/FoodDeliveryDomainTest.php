<?php

namespace Tests\Unit;

use App\Domain\Delivery\DistanceBasedFeeCalculator;
use App\Domain\Order\OrderStateMachine;
use App\Domain\Payment\AbstractPaymentMethod;
use App\Domain\Payment\CashOnDeliveryPayment;
use App\Domain\Payment\PaymentGatewayPayment;
use App\Domain\Payment\PaymentMethodFactory;
use App\Domain\Payment\WalletEscrowPayment;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidOrderTransitionException;
use App\Exceptions\OrderException;
use App\Exceptions\PaymentException;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use App\Interfaces\PaymentMethodInterface;
use App\Models\Order;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FoodDeliveryDomainTest extends TestCase
{
    public function test_order_state_machine_validates_all_256_status_pairs(): void
    {
        $statuses = OrderStateMachine::allStatuses();
        $this->assertCount(16, $statuses);

        $allowed = [
            Order::STATUS_PENDING_PAYMENT => [Order::STATUS_PAID, Order::STATUS_CANCELLED_BY_USER, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_PAID => [Order::STATUS_WAITING_MERCHANT, Order::STATUS_CANCELLED_BY_USER, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_WAITING_MERCHANT => [Order::STATUS_PREPARING, Order::STATUS_CANCELLED_BY_USER, Order::STATUS_CANCELLED_BY_MERCHANT, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_PREPARING => [Order::STATUS_SEARCHING_DRIVER, Order::STATUS_CANCELLED_BY_MERCHANT, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_SEARCHING_DRIVER => [Order::STATUS_DRIVER_ASSIGNED, Order::STATUS_CANCELLED_BY_MERCHANT, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_DRIVER_ASSIGNED => [Order::STATUS_ARRIVED_AT_MERCHANT, Order::STATUS_SEARCHING_DRIVER, Order::STATUS_DISPUTED, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_ARRIVED_AT_MERCHANT => [Order::STATUS_READY_FOR_PICKUP, Order::STATUS_DISPUTED, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_READY_FOR_PICKUP => [Order::STATUS_ON_DELIVERY, Order::STATUS_DISPUTED, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_ON_DELIVERY => [Order::STATUS_ARRIVED_AT_CUSTOMER, Order::STATUS_DISPUTED, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_ARRIVED_AT_CUSTOMER => [Order::STATUS_COMPLETED, Order::STATUS_DISPUTED, Order::STATUS_CANCELLED_BY_SYSTEM],
            Order::STATUS_COMPLETED => [Order::STATUS_DISPUTED],
            Order::STATUS_DISPUTED => [Order::STATUS_REFUNDED, Order::STATUS_COMPLETED],
            Order::STATUS_CANCELLED_BY_USER => [],
            Order::STATUS_CANCELLED_BY_MERCHANT => [],
            Order::STATUS_CANCELLED_BY_SYSTEM => [],
            Order::STATUS_REFUNDED => [],
        ];

        $checkedPairs = 0;
        foreach ($statuses as $from) {
            foreach ($statuses as $to) {
                $expected = in_array($to, $allowed[$from], true);
                $this->assertSame(
                    $expected,
                    OrderStateMachine::canTransition($from, $to),
                    "Transition {$from} -> {$to} mismatch"
                );
                $checkedPairs++;
            }
        }

        $this->assertSame(256, $checkedPairs);
    }

    public function test_order_state_machine_assert_throws_custom_exception_on_illegal_transition(): void
    {
        $this->expectException(InvalidOrderTransitionException::class);
        OrderStateMachine::assertTransition(Order::STATUS_WAITING_MERCHANT, Order::STATUS_ON_DELIVERY);
    }

    public function test_payment_method_polymorphism_inheritance_and_rupiah_trait(): void
    {
        $cod = PaymentMethodFactory::make('cod');
        $qris = PaymentMethodFactory::make('qris');
        $wallet = PaymentMethodFactory::make('antarpay');

        $this->assertInstanceOf(PaymentMethodInterface::class, $cod);
        $this->assertInstanceOf(AbstractPaymentMethod::class, $cod);
        $this->assertInstanceOf(CashOnDeliveryPayment::class, $cod);

        $this->assertInstanceOf(PaymentMethodInterface::class, $qris);
        $this->assertInstanceOf(AbstractPaymentMethod::class, $qris);
        $this->assertInstanceOf(PaymentGatewayPayment::class, $qris);

        $this->assertInstanceOf(PaymentMethodInterface::class, $wallet);
        $this->assertInstanceOf(AbstractPaymentMethod::class, $wallet);
        $this->assertInstanceOf(WalletEscrowPayment::class, $wallet);

        $this->assertSame(Order::STATUS_WAITING_MERCHANT, $cod->initialOrderStatus());
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $qris->initialOrderStatus());
        $this->assertSame(Order::STATUS_PENDING_PAYMENT, $wallet->initialOrderStatus());

        $this->assertFalse($cod->canBeMarkedPaidByGateway());
        $this->assertTrue($qris->canBeMarkedPaidByGateway());
        $this->assertFalse($wallet->canBeMarkedPaidByGateway());

        $this->assertFalse($cod->usesInstantWalletEscrow());
        $this->assertFalse($qris->usesInstantWalletEscrow());
        $this->assertTrue($wallet->usesInstantWalletEscrow());

        $this->assertSame(Order::ESCROW_COD_PENDING, $cod->initialEscrowStatus());
        $this->assertSame(Order::ESCROW_PENDING, $qris->initialEscrowStatus());
        $this->assertSame(Order::ESCROW_PENDING, $wallet->initialEscrowStatus());

        $qris->validateAmount(500000);
        $cod->validateAmount(150000);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('Rp 150.000');
        $cod->validateAmount(151000);
    }

    public function test_distance_based_fee_calculator_encapsulation_and_radius_guard(): void
    {
        $calculator = new DistanceBasedFeeCalculator(4000, 2500, 15.0);

        $this->assertInstanceOf(DeliveryFeeCalculatorInterface::class, $calculator);
        $this->assertSame(4000, $calculator->getBaseFee());
        $this->assertSame(2500, $calculator->getPerKmFee());
        $this->assertSame(15.0, $calculator->getMaxRadiusKm());

        $this->assertSame(4000, $calculator->calculate(0.8));
        $this->assertSame(7000, $calculator->calculate(2.2));

        $calculator->setBaseFee(5000);
        $this->assertSame(5000, $calculator->getBaseFee());

        $this->expectException(OrderException::class);
        $calculator->calculate(15.5);
    }

    public function test_distance_calculator_rejects_negative_base_fee(): void
    {
        $calculator = new DistanceBasedFeeCalculator;
        $this->expectException(InvalidArgumentException::class);
        $calculator->setBaseFee(-1000);
    }

    public function test_insufficient_balance_exception_inherits_payment_and_order_exceptions(): void
    {
        $exception = new InsufficientBalanceException('Saldo tidak cukup');

        $this->assertInstanceOf(PaymentException::class, $exception);
        $this->assertInstanceOf(OrderException::class, $exception);
        $this->assertSame('Saldo tidak cukup', $exception->getMessage());
    }
}
