<?php

namespace App\Providers;

use App\Services\Billing\ManualPaymentGateway;
use App\Services\Billing\PaymentGateway;
use App\Services\Monitoring\MonitoringClient;
use App\Services\Monitoring\SafeHttpClient;
use App\Services\Monitoring\UrlValidator;
use Illuminate\Auth\Middleware\RedirectIfAuthenticated;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(UrlValidator::class, fn (): UrlValidator => new UrlValidator(
            config('pulsewatch.ssrf'),
        ));

        $this->app->bind(MonitoringClient::class, SafeHttpClient::class);
        $this->app->bind(PaymentGateway::class, ManualPaymentGateway::class);
    }

    public function boot(): void
    {
        RedirectIfAuthenticated::redirectUsing(fn (): string => '/');

        if (config('app.force_https')) {
            URL::forceScheme('https');
        }
    }
}
