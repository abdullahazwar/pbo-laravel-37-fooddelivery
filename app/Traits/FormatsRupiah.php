<?php

namespace App\Traits;

trait FormatsRupiah
{
    public function formatRupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
