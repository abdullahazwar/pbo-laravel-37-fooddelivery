<?php

namespace App\Providers;

use App\Domain\Delivery\DistanceBasedFeeCalculator;
use App\Interfaces\DeliveryFeeCalculatorInterface;
use App\Interfaces\WalletLedgerInterface;
use App\Services\EscrowWalletService;
use App\Services\PlatformConfigService;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PlatformConfigService::class);
        $this->app->singleton(WalletLedgerInterface::class, EscrowWalletService::class);

        $this->app->bind(DeliveryFeeCalculatorInterface::class, function ($app): DistanceBasedFeeCalculator {
            /** @var PlatformConfigService $cfg */
            $cfg = $app->make(PlatformConfigService::class);

            return new DistanceBasedFeeCalculator(
                $cfg->getBaseFee(),
                $cfg->getPerKmFee(),
                $cfg->getMaxRadiusKm(),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() && str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
