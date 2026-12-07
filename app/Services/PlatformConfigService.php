<?php

namespace App\Services;

use App\Models\PlatformSetting;
use Illuminate\Database\QueryException;
use InvalidArgumentException;

class PlatformConfigService
{
    private int $defaultMerchantCommissionPercent = 15;

    private int $defaultDriverCommissionPercent = 10;

    private int $defaultMerchantAcceptTimeoutSec = 180;

    private int $defaultDriverOfferTimeoutSec = 45;

    public function getBaseFee(): int
    {
        return (int) $this->read('base_fee', config('delivery.base_fee', 4000));
    }

    public function getPerKmFee(): int
    {
        return (int) $this->read('per_km_fee', config('delivery.per_km_fee', 2500));
    }

    public function getMaxRadiusKm(): float
    {
        return (float) $this->read('max_radius_km', config('delivery.max_radius_km', 15.0));
    }

    public function getServiceFee(): int
    {
        return (int) $this->read('service_fee', config('delivery.service_fee', 2000));
    }

    public function getMerchantCommissionPercent(): int
    {
        return (int) $this->read('merchant_commission_percent', $this->defaultMerchantCommissionPercent);
    }

    public function getDriverCommissionPercent(): int
    {
        return (int) $this->read('driver_commission_percent', $this->defaultDriverCommissionPercent);
    }

    public function getMerchantAcceptTimeoutSec(): int
    {
        return (int) $this->read('merchant_accept_timeout_sec', $this->defaultMerchantAcceptTimeoutSec);
    }

    public function getDriverOfferTimeoutSec(): int
    {
        return (int) $this->read('driver_offer_timeout_sec', $this->defaultDriverOfferTimeoutSec);
    }

    public function updateSettings(array $settings): void
    {
        $map = [
            'base_fee' => 'Tarif dasar ongkir (Rp)',
            'per_km_fee' => 'Tarif ongkir per km tambahan (Rp)',
            'max_radius_km' => 'Radius maksimal pengantaran (km)',
            'service_fee' => 'Biaya layanan platform per transaksi (Rp)',
            'merchant_commission_percent' => 'Persentase komisi platform dari restoran (%)',
            'driver_commission_percent' => 'Persentase komisi platform dari ongkir kurir (%)',
            'merchant_accept_timeout_sec' => 'Batas waktu konfirmasi resto sebelum auto-reject (detik)',
            'driver_offer_timeout_sec' => 'Batas waktu tawaran order kurir sebelum re-dispatch (detik)',
        ];

        foreach ($settings as $key => $value) {
            if (! array_key_exists($key, $map)) {
                continue;
            }
            if (in_array($key, ['merchant_commission_percent', 'driver_commission_percent'], true)) {
                $pct = (int) $value;
                if ($pct < 0 || $pct > 80) {
                    throw new InvalidArgumentException("Persentase komisi {$key} harus di antara 0-80%.");
                }
            }
            PlatformSetting::setValue($key, $value, $map[$key]);
        }
    }

    private function read(string $key, mixed $default): mixed
    {
        try {
            return PlatformSetting::getValue($key, $default);
        } catch (QueryException) {
            return $default;
        }
    }
}
