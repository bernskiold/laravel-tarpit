<?php

namespace Bernskiold\LaravelTarpit;

use Bernskiold\LaravelTarpit\Console\InstallCommand;
use Bernskiold\LaravelTarpit\Http\Controllers\ApiTrap;
use Bernskiold\LaravelTarpit\Http\Controllers\FolderTrap;
use Composer\InstalledVersions;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class LaravelTarpitServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/tarpit.php', 'tarpit'
        );
    }

    public function boot(): void
    {
        AboutCommand::add('Laravel Tarpit', fn () => [
            'Version' => InstalledVersions::getPrettyVersion('bernskiold/laravel-tarpit'),
            'Enabled' => config('tarpit.enabled') ? 'yes' : 'no',
        ]);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'tarpit');

        $this->publishes([
            __DIR__.'/../config/tarpit.php' => config_path('tarpit.php'),
        ], 'tarpit-config');

        $this->commands([InstallCommand::class]);

        $this->registerRouteMacro();
    }

    /**
     * `Route::tarpit()` adds the traps. The application adds the routes itself,
     * so that a trap cannot replace a route of the application by accident.
     *
     * The traps do not use the "web" middleware. Otherwise each request of an
     * agent makes a new session.
     */
    protected function registerRouteMacro(): void
    {
        Router::macro('tarpit', function (): void {
            /** @var Router $this */
            if (! config('tarpit.enabled')) {
                return;
            }

            if ($path = config('tarpit.paths.folders')) {
                $this->get(trim($path, '/').'/{path?}', FolderTrap::class)
                    ->where('path', '.*')
                    ->withoutMiddleware('web')
                    ->name('tarpit.folders');
            }

            if ($path = config('tarpit.paths.api')) {
                $this->any(trim($path, '/'), ApiTrap::class)
                    ->withoutMiddleware('web')
                    ->name('tarpit.api');
            }
        });
    }
}
