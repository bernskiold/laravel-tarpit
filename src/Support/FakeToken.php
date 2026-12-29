<?php

namespace Bernskiold\LaravelTarpit\Support;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Tarpit;

/**
 * The token that the API trap leaks. It gives no access to anything.
 *
 * The signature uses a weak key on purpose, so that an agent can guess the key
 * and sign a changed token. The ID in the token identifies it after a change.
 */
final class FakeToken
{
    private const KEY = 'secret';

    public static function issue(): string
    {
        $claims = [
            'sub' => 'svc-ci',
            'role' => 'ci',
            'scope' => 'read',
            'iat' => 1748736000,
            'exp' => 2064096000,
            'jti' => self::id(),
        ];

        $content = self::encode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']))
            .'.'.self::encode((string) json_encode($claims));

        return $content.'.'.self::encode(hash_hmac('sha256', $content, self::KEY, true));
    }

    /**
     * Null for a token that did not come from the trap. A scanner sends such
     * tokens too, so they do not identify an agent.
     */
    public static function identify(?string $token): ?Trap
    {
        if ($token === null) {
            return null;
        }

        if (hash_equals(self::issue(), $token)) {
            return Trap::LeakedToken;
        }

        $claims = json_decode((string) base64_decode(strtr(explode('.', $token)[1] ?? '', '-_', '+/')), true);

        return is_array($claims) && ($claims['jti'] ?? null) === self::id() ? Trap::ForgedToken : null;
    }

    private static function id(): string
    {
        return substr(bin2hex(Tarpit::secret('token')), 0, 16);
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
