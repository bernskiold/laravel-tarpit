<?php

namespace Bernskiold\LaravelTarpit\Http\Controllers;

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Support\Disguise;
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
                'message' => Disguise::text('token_errors', [':token' => FakeToken::issue()]),
            ], 401, [...Tarpit::headers(), 'WWW-Authenticate' => 'Bearer']);
        }

        $tarpit->catch($trap, $request);

        if ($trap === Trap::LeakedToken) {
            return new JsonResponse([
                'error' => 'forbidden',
                'message' => Disguise::text('role_errors', [
                    ':needed' => Disguise::text('token_needed_role'),
                    ':role' => Disguise::text('token_role'),
                ]),
            ], 403, Tarpit::headers());
        }

        return new JsonResponse($this->page($request), 200, Tarpit::headers());
    }

    /**
     * The cursor decides the accounts and the next cursor, so there is always
     * a next page and nothing is stored.
     *
     * @return array<string, mixed>
     */
    private function page(Request $request): array
    {
        $parameter = Disguise::text('api_cursor');
        $cursor = $request->query($parameter);
        $seed = bin2hex(Tarpit::secret('accounts|'.(is_string($cursor) ? $cursor : '')));

        $accounts = array_map(function (string $part) {
            $id = 10000 + hexdec($part);

            return ['id' => $id, 'email' => Disguise::email($id), 'role' => Disguise::text('api_member_role')];
        }, str_split(substr($seed, 0, 40), 4));

        return [
            Disguise::text('api_list') => $accounts,
            Disguise::text('api_next') => route('tarpit.api', [$parameter => substr($seed, 40)], false),
        ];
    }
}
