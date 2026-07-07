<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use App\Services\FinancialHealthScoreService;
use App\Services\CashflowAnalyzerService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FinancialHealthScoreService::class);
        $this->app->singleton(CashflowAnalyzerService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Locale Indonesia untuk Carbon date translations
        Carbon::setLocale(config('app.locale', 'id'));

        // Force HTTPS di production
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Gunakan Tailwind pagination
        Paginator::useTailwind();
    }
}

