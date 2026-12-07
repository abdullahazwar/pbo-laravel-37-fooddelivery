<?php

namespace App\Interfaces;

interface DeliveryFeeCalculatorInterface
{
    public function calculate(float $distanceKm): int;

    public function estimate(float $distanceKm): int;
}
