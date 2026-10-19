<?php

namespace App\Providers;

use App\Domain\Payment\FakeMidtransGateway;
use App\Domain\Payment\MidtransGateway;
use App\Domain\Payment\PaymentGatewayInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, function (): PaymentGatewayInterface {
            return config('midtrans.server_key')
                ? new MidtransGateway
                : new FakeMidtransGateway;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
