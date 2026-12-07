<?php

namespace App\Providers;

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
        // Dipasang di subpath https://pakwi.my.id/ujian-online lewat reverse proxy:
        // paksa semua URL (asset, route) memakai APP_URL agar berawalan /ujian-online dan https.
        if ($root = config('app.url')) {
            URL::forceRootUrl($root);
        }
        URL::forceScheme('https');
    }
}
