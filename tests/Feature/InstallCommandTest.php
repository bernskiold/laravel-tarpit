<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->configPath = sys_get_temp_dir().'/tarpit-'.uniqid();
    File::makeDirectory($this->configPath);
    app()->useConfigPath($this->configPath);
});

afterEach(fn () => File::deleteDirectory($this->configPath));

it('writes random paths to the configuration', function () {
    $paths = collect(range(1, 10))->map(function () {
        $this->artisan('tarpit:install', ['--force' => true])->assertSuccessful();

        return (require $this->configPath.'/tarpit.php')['paths'];
    });

    expect($paths->pluck('folders')->unique()->count())->toBeGreaterThan(1)
        ->and($paths->pluck('api')->unique()->count())->toBeGreaterThan(1)
        ->and($paths->pluck('folders')->filter()->count())->toBe(10);
});

it('does not replace a configuration file without --force', function () {
    File::put($this->configPath.'/tarpit.php', 'mine');

    $this->artisan('tarpit:install')->assertFailed();

    expect(File::get($this->configPath.'/tarpit.php'))->toBe('mine');
});

it('does not select a path that a route uses', function () {
    // Leaves only "api/v0/..." free for the API trap.
    foreach (['admin', 'beta', 'core', 'internal', 'legacy', 'old', 'private', 'staff', 'system'] as $area) {
        foreach (['accounts', 'clients', 'contacts', 'customers', 'members', 'people', 'profiles', 'users'] as $name) {
            Route::get("api/{$area}/{$name}/{id}", fn () => '');
        }
    }

    $this->artisan('tarpit:install')->assertSuccessful();

    expect((require $this->configPath.'/tarpit.php')['paths']['api'])->toStartWith('api/v0/');
});
