<?php

namespace App\Domain\Delivery;

use App\Exceptions\OrderException;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use InvalidArgumentException;

class DistanceBasedFeeCalculator implements DeliveryFeeCalculatorInterface
{
    public function __construct(
        private int $baseFee = 4000,
        private int $perKmFee = 2500,
        private float $maxRadiusKm = 15.0,
    ) {}

    public function getBaseFee(): int
    {
        return $this->baseFee;
    }

    public function setBaseFee(int $fee): void
    {
        if ($fee < 0) {
            throw new InvalidArgumentException('Tarif dasar tidak boleh negatif.');
        }

        $this->baseFee = $fee;
    }

    public function getPerKmFee(): int
    {
        return $this->perKmFee;
    }

    public function setPerKmFee(int $fee): void
    {
        if ($fee < 0) {
            throw new InvalidArgumentException('Tarif per kilometer tidak boleh negatif.');
        }

        $this->perKmFee = $fee;
    }

    public function getMaxRadiusKm(): float
    {
        return $this->maxRadiusKm;
    }

    public function setMaxRadiusKm(float $radiusKm): void
    {
        if ($radiusKm <= 0) {
            throw new InvalidArgumentException('Radius maksimal pengantaran harus lebih dari 0 km.');
        }

        $this->maxRadiusKm = $radiusKm;
    }

    public function calculate(float $distanceKm): int
    {
        if ($distanceKm < 0 || $distanceKm > $this->maxRadiusKm) {
            throw new OrderException("Alamat pengiriman di luar jangkauan layanan (maksimal {$this->maxRadiusKm} km).");
        }

        return $this->estimate($distanceKm);
    }

    public function estimate(float $distanceKm): int
    {
        $extraCost = round(max(0.0, $distanceKm - 1.0) * $this->perKmFee, 4);
        $fee = $this->baseFee + (int) ceil($extraCost);

        return (int) (ceil($fee / 1000) * 1000);
    }
}
