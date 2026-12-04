<?php

namespace App\Providers;

use App\Mail\Transport\EmailitTransport;
use App\Services\EmailitService;
use App\Services\UI\UIChangesCollector;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registrar como singleton para que sea la misma instancia en toda la request
        // TODO: Analizar si es mejor singleton o scoped
        $this->app->scoped(UIChangesCollector::class, function ($app) {
            return new UIChangesCollector();
        });

        $this->app->singleton(EmailitService::class, function ($app) {
            return new EmailitService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Mail::extend('emailit', function (array $config = []) {
            return new EmailitTransport($this->app->make(EmailitService::class));
        });
    }
}
