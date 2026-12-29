<?php

namespace Bernskiold\LaravelTarpit\Support;

use Bernskiold\LaravelTarpit\Tarpit;
use Random\Randomizer;

/**
 * A folder that does not exist. The path decides the contents, so the same
 * path always shows the same folders and files, and nothing is stored.
 */
final class FakeFolder
{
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
        $names = $this->pick($random, Disguise::names('folder_names'), $random->getInt(2, 5));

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
        $names = $this->pick($random, Disguise::names('file_names'), $random->getInt(3, 6));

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
            default => Disguise::text('file_notes', [':path' => $this->nextFolder().'/']),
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
        $rows = Disguise::text('csv_header')."\n";

        for ($i = 0, $count = $random->getInt(8, 20); $i < $count; $i++) {
            $id = $random->getInt(1000, 99999);

            $email = Disguise::email($id);

            // The hash has the bcrypt format, but no password belongs to it.
            $hash = '$2y$12$'.substr(strtr(base64_encode($random->getBytes(42)), '+', '.'), 0, 53);
            $rows .= "{$id},{$email},{$hash},{$this->date($random, 'Y-m-d H:i:s')}\n";
        }

        return $rows;
    }

    private function json(string $name): string
    {
        $random = $this->random('file|'.$name);

        return json_encode([
            'job' => Disguise::text('job_name'),
            'status' => 'complete',
            'finished_at' => $this->date($random, 'Y-m-d\TH:i:s\Z'),
            'sha256' => bin2hex($random->getBytes(32)),
            'location' => $this->nextFolder().'/',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n";
    }

    private function random(string $purpose): Randomizer
    {
        return Tarpit::random("folder|{$purpose}|{$this->path}");
    }

    /**
     * @param  array<int, string>  $values
     * @return array<int, string>
     */
    private function pick(Randomizer $random, array $values, int $count): array
    {
        return array_map(fn (int $key) => $values[$key], $random->pickArrayKeys($values, min($count, count($values))));
    }

    /**
     * A date in 2023, 2024 or 2025.
     */
    private function date(Randomizer $random, string $format): string
    {
        return gmdate($format, $random->getInt(1672531200, 1767225599));
    }
}
