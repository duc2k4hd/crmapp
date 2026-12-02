<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Blade::component('layouts.crm', 'layouts.crm');
        Blade::component('layouts.guest', 'layouts.guest');

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
