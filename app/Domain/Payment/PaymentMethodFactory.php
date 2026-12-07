<?php

namespace App\Domain\Payment;

use App\Exceptions\PaymentException;
use App\Interfaces\PaymentMethodInterface;
use App\Models\Payment;

final class PaymentMethodFactory
{
    public static function make(string $code): PaymentMethodInterface
    {
        if (! array_key_exists($code, Payment::METHODS)) {
            throw new PaymentException("Metode pembayaran tidak dikenali: {$code}.");
        }

        return match ($code) {
            'cod' => new CashOnDeliveryPayment($code),
            'antarpay' => new WalletEscrowPayment($code),
            default => new PaymentGatewayPayment($code),
        };
    }
}
