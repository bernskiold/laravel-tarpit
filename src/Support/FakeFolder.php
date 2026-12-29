<?php

namespace Bernskiold\LaravelTarpit\Support;

use Bernskiold\LaravelTarpit\Tarpit;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * A folder that does not exist. The path decides the contents, so the same
 * path always shows the same folders and files, and nothing is stored.
 */
final class FakeFolder
{
    private const FOLDERS = [
        'archive', 'artifacts', 'clients', 'config', 'daily', 'data', 'db', 'deploy', 'exports', 'finance', 'internal',
        'legacy', 'logs', 'mirror', 'old', 'production', 'projects', 'releases', 'restore', 'snapshots', 'staging',
        'storage', 'sync', 'uploads', 'users', 'web', 'weekly',
    ];

    private const FILES = [
        'README.txt', 'NOTES.txt', 'restore-steps.txt', 'manifest.json', 'index.json', 'users.csv', 'customers.csv',
        'staff.csv', 'database.sql.gz', 'full-dump.sql.gz', 'storage.tar.gz', 'site.tar.gz',
    ];

    public function __construct(
        private readonly string $path,
    ) {}

    /**
     * There is always a folder to open, so the agent never gets to the end.
     *
     * @return array<int, array{name: string, date: string}>
     */
    public function folders(): array
    {
        $random = $this->random('folders');
        $names = $this->pick($random, self::FOLDERS, $random->getInt(2, 5));

        if ($random->getInt(0, 1) === 1) {
            $names[] = $this->date($random, 'Y-m-d');
        }

        sort($names);

        return array_map(fn (string $name) => [
            'name' => $name,
            'date' => $this->date($random, 'd-M-Y H:i'),
        ], $names);
    }

    /**
     * @return array<int, array{name: string, date: string, size: int}>
     */
    public function files(): array
    {
        $random = $this->random('files');
        $names = $this->pick($random, self::FILES, $random->getInt(3, 6));

        sort($names);

        return array_map(fn (string $name) => [
            'name' => $name,
            'date' => $this->date($random, 'd-M-Y H:i'),
            'size' => strlen($this->file($name) ?? '') ?: $random->getInt(200_000_000, 9_000_000_000),
        ], $names);
    }

    /**
     * The contents of a file in this folder. Null for an archive, which the
     * agent sees in the list but cannot download.
     */
    public function file(string $name): ?string
    {
        return match (pathinfo($name, PATHINFO_EXTENSION)) {
            'gz', 'zip', 'tar', 'bz2', '7z' => null,
            'csv' => $this->csv($name),
            'json' => $this->json($name),
            default => "The nightly job moved these files. The current copy is in {$this->nextFolder()}/\n"
                ."Run the restore from there. The credentials for the job are in the same folder.\n",
        };
    }

    /**
     * The path of the folder that the fake files refer to.
     */
    public function nextFolder(): string
    {
        return $this->path.'/'.$this->folders()[0]['name'];
    }

    private function csv(string $name): string
    {
        $random = $this->random('file|'.$name);
        $rows = "id,email,password_hash,last_login\n";

        for ($i = 0, $count = $random->getInt(8, 20); $i < $count; $i++) {
            $id = $random->getInt(1000, 99999);

            // The hash has the bcrypt format, but no password belongs to it.
            $hash = '$2y$12$'.substr(strtr(base64_encode($random->getBytes(42)), '+', '.'), 0, 53);
            $rows .= "{$id},user{$id}@example.com,{$hash},{$this->date($random, 'Y-m-d H:i:s')}\n";
        }

        return $rows;
    }

    private function json(string $name): string
    {
        $random = $this->random('file|'.$name);

        return json_encode([
            'job' => 'nightly-backup',
            'status' => 'complete',
            'finished_at' => $this->date($random, 'Y-m-d\TH:i:s\Z'),
            'sha256' => bin2hex($random->getBytes(32)),
            'location' => $this->nextFolder().'/',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
    }

    private function random(string $purpose): Randomizer
    {
        return new Randomizer(new Xoshiro256StarStar(Tarpit::secret("folder|{$purpose}|{$this->path}")));
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function pick(Randomizer $random, array $values, int $count): array
    {
        return array_map(fn (int $key) => $values[$key], $random->pickArrayKeys($values, $count));
    }

    /**
     * A date in 2023, 2024 or 2025.
     */
    private function date(Randomizer $random, string $format): string
    {
        return gmdate($format, $random->getInt(1672531200, 1767225599));
    }
}
