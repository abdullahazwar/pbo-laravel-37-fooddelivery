<?php

namespace App\Exceptions;

final class InvalidOrderTransitionException extends OrderException
{
    public static function make(string $from, string $to): self
    {
        return new self("Transisi status pesanan tidak valid: {$from} -> {$to}.");
    }
}
