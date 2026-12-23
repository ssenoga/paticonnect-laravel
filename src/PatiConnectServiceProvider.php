<?php

namespace PatiConnect\Laravel;

use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

final class PatiConnectServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/paticonnect.php', 'paticonnect');
        $this->app->singleton(PatiConnect::class, fn ($app) =>
            new PatiConnect($app->make(Factory::class), $app['config']['paticonnect']));
    }
}
