<?php

namespace Bernskiold\LaravelTarpit\Enums;

enum Trap: string
{
    case Folders = 'folders';
    case LeakedToken = 'leaked-token';
    case ForgedToken = 'forged-token';

    /**
     * What the agent did, as a full sentence.
     */
    public function description(): string
    {
        return match ($this) {
            self::Folders => 'It followed a leaked address into the endless folders.',
            self::LeakedToken => 'It used the token that the API trap leaked.',
            self::ForgedToken => 'It changed the leaked token to get more access.',
        };
    }
}
