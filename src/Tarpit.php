<?php

namespace Bernskiold\LaravelTarpit;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Events\AgentCaught;
use Bernskiold\LaravelTarpit\Notifications\AgentCaughtNotification;
use Bernskiold\LaravelTarpit\Support\Disguise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

class Tarpit
{
    /**
     * Headers for each trap response. No cache keeps it, no search engine
     * shows it, and a browser runs no script in it.
     *
     * @return array<string, string>
     */
    public static function headers(): array
    {
        return [
            'Cache-Control' => 'no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Security-Policy' => Disguise::text('policy'),
            'X-Content-Type-Options' => 'nosniff',
        ];
    }

    /**
     * Reports the agent and makes it wait. If the cache, the queue or a
     * listener fails, the trap still answers as usual.
     */
    public function catch(Trap $trap, Request $request): void
    {
        rescue(fn () => $this->report(CaughtAgent::fromRequest($trap, $request)));
        rescue(fn () => $this->delay());
    }

    /**
     * 32 bytes that are always the same for this purpose in this application.
     * An agent cannot calculate them, and they do not show the application key.
     */
    public static function secret(string $purpose): string
    {
        return hash_hmac('sha256', 'tarpit|'.$purpose, (string) config('app.key'), true);
    }

    /**
     * Random numbers that are always the same for this purpose in this
     * application.
     */
    public static function random(string $purpose): Randomizer
    {
        return new Randomizer(new Xoshiro256StarStar(self::secret($purpose)));
    }

    protected function report(CaughtAgent $agent): void
    {
        $isNew = Cache::add(
            "tarpit:caught:{$agent->trap->value}:{$agent->ip}",
            true,
            now()->addMinutes((int) config('tarpit.alerts.cooldown_minutes')),
        );

        if (! $isNew) {
            return;
        }

        Log::channel(config('tarpit.log_channel'))->warning('The tarpit caught a probable AI agent', [
            'trap' => $agent->trap->value,
            'ip' => $agent->ip,
            'method' => $agent->method,
            'url' => $agent->url,
            'user_agent' => $agent->userAgent,
        ]);

        // A listener of the application can fail. The e-mail must not depend on it.
        rescue(fn () => event(new AgentCaught($agent)));

        $this->sendMail($agent);
    }

    protected function sendMail(CaughtAgent $agent): void
    {
        $addresses = array_filter(array_map('trim', explode(',', (string) config('tarpit.alerts.mail_to'))));

        if ($addresses === []) {
            return;
        }

        RateLimiter::attempt(
            'tarpit:mails',
            (int) config('tarpit.alerts.max_mails_per_hour'),
            fn () => Notification::route('mail', $addresses)->notify(new AgentCaughtNotification($agent)),
            3600,
        );
    }

    /**
     * Waits only if a slot is free. Without this limit, an agent can keep all
     * the PHP workers busy and stop the application.
     */
    protected function delay(): void
    {
        $seconds = (int) config('tarpit.delay.seconds');

        if ($seconds <= 0) {
            return;
        }

        for ($slot = 0; $slot < (int) config('tarpit.delay.max_concurrent'); $slot++) {
            // The lock expires if the worker stops before it releases the lock.
            $lock = Cache::lock("tarpit:delay:{$slot}", $seconds + 5);

            if ($lock->get()) {
                try {
                    Sleep::for($seconds)->seconds();
                } finally {
                    $lock->release();
                }

                return;
            }
        }
    }
}
