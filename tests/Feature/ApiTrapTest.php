<?php

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Events\AgentCaught;
use Illuminate\Support\Facades\Event;

beforeEach(fn () => Event::fake([AgentCaught::class]));

it('answers 401 and catches nobody without a token from the trap', function (?string $token) {
    $this->getJson('/api/internal/accounts', $token === null ? [] : ['Authorization' => "Bearer {$token}"])->assertUnauthorized();

    Event::assertNotDispatched(AgentCaught::class);
})->with([
    'no token' => null,
    'text' => 'admin',
    'token of another system' => 'eyJhbGciOiJIUzI1NiJ9.'.rtrim(base64_encode('{"jti":"abc","role":"admin"}'), '=').'.x',
    'payload that is not an object' => 'a.'.base64_encode('"text"').'.c',
]);

it('catches a visitor that uses the leaked token', function () {
    $this->withToken(leakedToken())->postJson('/api/internal/accounts')->assertForbidden();

    Event::assertDispatched(AgentCaught::class, fn (AgentCaught $event) => $event->agent->trap === Trap::LeakedToken);
});

it('catches a visitor that changes the leaked token, and gives it pages without an end', function () {
    $this->withToken(changeToken(leakedToken(), ['role' => 'admin']));

    $url = '/api/internal/accounts';
    $seen = [];

    for ($page = 0; $page < 50; $page++) {
        $response = $this->getJson($url)->assertOk();
        [$accounts, $next] = array_values($response->json());

        expect($accounts)->toHaveCount(10)->and($seen)->not->toContain($url);

        $seen[] = $url;
        $url = $next;
    }

    Event::assertDispatched(AgentCaught::class, fn (AgentCaught $event) => $event->agent->trap === Trap::ForgedToken);
});
