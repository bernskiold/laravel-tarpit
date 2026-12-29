<?php

namespace Bernskiold\LaravelTarpit\Console;

use Closure;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Arr;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Writes the configuration file with paths that are random for each
 * application. The paths go in a file and not in a calculation, because
 * robots.txt contains them and they must not change with the application key.
 */
#[AsCommand(name: 'tarpit:install')]
class InstallCommand extends Command
{
    protected $signature = 'tarpit:install {--force : Replace the configuration file if it exists}';

    protected $description = 'Write the tarpit configuration with random paths for the traps.';

    public function handle(Router $router, Filesystem $files): int
    {
        $target = config_path('tarpit.php');

        if ($files->exists($target) && ! $this->option('force')) {
            $this->components->error('The file config/tarpit.php exists. Use --force to replace it.');

            return self::FAILURE;
        }

        $folders = $this->freePath($router, fn () => Arr::random([
            'archive', 'backup', 'backups', 'copies', 'dump', 'dumps', 'export', 'exports', 'files', 'mirror', 'old',
            'restore', 'snapshots', 'transfer',
        ]).Arr::random(['-2023', '-2024', '-2025', '-db', '-internal', '-old', '-prod', '-server', '-site', '-tmp', '-www']));

        $api = $this->freePath($router, fn () => 'api/'
            .Arr::random(['admin', 'beta', 'core', 'internal', 'legacy', 'old', 'private', 'staff', 'system', 'v0'])
            .'/'.Arr::random(['accounts', 'clients', 'contacts', 'customers', 'members', 'people', 'profiles', 'users']));

        $files->put($target, str_replace(
            ["'folders' => null", "'api' => null"],
            ["'folders' => '{$folders}'", "'api' => '{$api}'"],
            $files->get(__DIR__.'/../../config/tarpit.php'),
        ));

        $this->components->info('Wrote config/tarpit.php. Do these steps now:');
        $this->components->bulletList([
            'Add Route::tarpit(); at the top of routes/web.php.',
            'Add <x-tarpit::links /> to your layout, before </body>.',
            'Add the lines below to public/robots.txt.',
        ]);
        $this->line("User-agent: *\nDisallow: /{$folders}\nDisallow: /{$api}");

        return self::SUCCESS;
    }

    /**
     * A path that no route and no public file uses. A route that accepts all
     * paths does not count, because the traps come before it.
     *
     * @param  Closure(): string  $suggest
     */
    protected function freePath(Router $router, Closure $suggest): string
    {
        $used = collect($router->getRoutes()->getRoutes())
            ->reject(fn (Route $route) => str_starts_with((string) $route->getName(), 'tarpit.'))
            ->map(fn (Route $route) => $route->uri().'/');

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $path = $suggest();

            if (! $used->contains(fn (string $uri) => str_starts_with($uri, $path.'/')) && ! file_exists(public_path($path))) {
                return $path;
            }
        }

        throw new RuntimeException('No free path found. Set the paths in config/tarpit.php yourself.');
    }
}
