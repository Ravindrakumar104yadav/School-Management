<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;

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
        $geminiCaBundle = config('ai.providers.gemini.ca_bundle');

        if (is_string($geminiCaBundle) && is_file($geminiCaBundle)) {
            Http::globalOptions(['verify' => $geminiCaBundle]);
        }

        View::addNamespace(
            'admin',
            resource_path('views/admin')
        );

        Blade::anonymousComponentPath(
            resource_path('views/admin/components'),
            'admin'
        );
    }
}
