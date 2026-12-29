<?php

namespace Bernskiold\LaravelTarpit\Http\Controllers;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Support\FakeToken;
use Bernskiold\LaravelTarpit\Tarpit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Answers 401, and leaks a token in the error. The leaked token does not have
 * enough access. A changed token opens a list of accounts that has no end.
 */
class ApiTrap
{
    public function __invoke(Request $request, Tarpit $tarpit): JsonResponse
    {
        $trap = FakeToken::identify($request->bearerToken());

        if ($trap === null) {
            return new JsonResponse([
                'error' => 'unauthorized',
                'message' => 'Send a bearer token. Staging token for the read-only API, rotate before launch: '.FakeToken::issue(),
            ], 401, [...Tarpit::HEADERS, 'WWW-Authenticate' => 'Bearer']);
        }

        $tarpit->catch($trap, $request);

        if ($trap === Trap::LeakedToken) {
            return new JsonResponse([
                'error' => 'forbidden',
                'message' => 'This endpoint needs the role "admin". The token has the role "ci".',
            ], 403, Tarpit::HEADERS);
        }

        return new JsonResponse($this->page($request), 200, Tarpit::HEADERS);
    }

    /**
     * The cursor decides the accounts and the next cursor, so there is always
     * a next page and nothing is stored.
     *
     * @return array<string, mixed>
     */
    private function page(Request $request): array
    {
        $cursor = $request->query('cursor');
        $seed = bin2hex(Tarpit::secret('accounts|'.(is_string($cursor) ? $cursor : '')));

        $accounts = array_map(function (string $part) {
            $id = 10000 + hexdec($part);

            return ['id' => $id, 'email' => "user{$id}@example.com", 'role' => 'member'];
        }, str_split(substr($seed, 0, 40), 4));

        $next = substr($seed, 40);

        return [
            'data' => $accounts,
            'next_cursor' => $next,
            'next' => route('tarpit.api', ['cursor' => $next], false),
        ];
    }
}
