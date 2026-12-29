<?php

namespace Bernskiold\LaravelTarpit;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The details of a request that a trap caught.
 */
final class CaughtAgent
{
    public function __construct(
        public readonly Trap $trap,
        public readonly string $ip,
        public readonly string $method,
        public readonly string $url,
        public readonly string $userAgent,
        public readonly CarbonImmutable $caughtAt,
    ) {}

    public static function fromRequest(Trap $trap, Request $request): self
    {
        return new self(
            trap: $trap,
            ip: (string) $request->ip(),
            method: self::clean($request->method()),
            url: self::clean($request->fullUrl()),
            userAgent: self::clean((string) $request->userAgent()),
            caughtAt: CarbonImmutable::now(),
        );
    }

    /**
     * The agent controls these values. Text that is not valid UTF-8 stops the
     * queue, and a line break can add a false line to a log.
     */
    private static function clean(string $value): string
    {
        return Str::limit((string) preg_replace('/[\p{Cc}\p{Cf}]/u', '', mb_scrub($value, 'UTF-8')), 500);
    }
}
