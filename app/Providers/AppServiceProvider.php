<?php

namespace App\Providers;

use App\Domain\Delivery\DistanceBasedFeeCalculator;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DeliveryFeeCalculatorInterface::class, fn (): DistanceBasedFeeCalculator => new DistanceBasedFeeCalculator(
            (int) config('delivery.base_fee', 4000),
            (int) config('delivery.per_km_fee', 2500),
            (float) config('delivery.max_radius_km', 15.0),
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
