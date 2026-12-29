<?php

namespace Bernskiold\LaravelTarpit\Tests;

use Bernskiold\LaravelTarpit\LaravelTarpitServiceProvider;
use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            LaravelTarpitServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.name', 'Acme');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('tarpit.paths', ['folders' => 'backups', 'api' => 'api/internal/accounts']);
        $app['config']->set('tarpit.alerts.mail_to', 'security@example.com, erik@example.com');
    }

    protected function defineWebRoutes($router): void
    {
        Route::tarpit();
        Route::get('/{page}', fn () => 'page')->where('page', '.*');
    }
}
