<?php

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

function useEmptyRouter(): void
{
    $router = new Router(app('events'), app());

    app()->instance('router', $router);
    Route::swap($router);
}

it('adds the hidden links', function () {
    expect(Blade::render('<x-tarpit::links />'))
        ->toMatch('#^<(div|span|p) [^>]*hidden#')
        ->toContain('href="/backups/"')
        ->toContain('href="/api/internal/accounts"');
});

it('adds no routes and no links when it is off', function () {
    config()->set('tarpit.enabled', false);
    useEmptyRouter();

    Route::tarpit();

    expect(Route::getRoutes()->count())->toBe(0)
        ->and(trim(Blade::render('<x-tarpit::links />')))->toBe('');
});

it('uses the configured paths and leaves out a trap without a path', function () {
    config()->set('tarpit.paths', ['folders' => '/old-site/', 'api' => null]);
    useEmptyRouter();

    Route::tarpit();

    expect(collect(Route::getRoutes()->getRoutes())->map->uri()->all())->toBe(['old-site/{path?}']);
});
