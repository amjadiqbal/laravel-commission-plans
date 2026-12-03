<?php

namespace AmjadIqbal\CommissionPlans;

use AmjadIqbal\CommissionPlans\Console\DemoSeedCommand;
use AmjadIqbal\CommissionPlans\Console\RunCommand;
use AmjadIqbal\CommissionPlans\Engine\PayoutEngine;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class CommissionPlansServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/commission-plans.php', 'commission-plans');
        $this->app->bind(PayoutEngine::class, fn () => PayoutEngine::fromConfig());
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'commission-plans');

        if ($this->app->runningInConsole()) {
            $this->commands([RunCommand::class, DemoSeedCommand::class]);
            $this->publishes([__DIR__.'/../config/commission-plans.php' => config_path('commission-plans.php')], 'commission-plans-config');
        }

        if (config('commission-plans.back_office.enabled')) {
            Route::middleware(config('commission-plans.back_office.middleware', ['web', 'auth']))
                ->prefix(config('commission-plans.back_office.prefix', 'commission-plans'))
                ->name('commission-plans.')
                ->group(__DIR__.'/../routes/back-office.php');
        }
    }
}
