<?php

namespace Bernskiold\LaravelTarpit\Events;

use Bernskiold\LaravelTarpit\CaughtAgent;

/**
 * A trap caught an agent. The package dispatches this event once for each IP
 * address and trap in the cooldown period.
 */
class AgentCaught
{
    public function __construct(
        public readonly CaughtAgent $agent,
    ) {}
}
