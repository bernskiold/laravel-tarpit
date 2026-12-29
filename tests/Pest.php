<?php

use Bernskiold\LaravelTarpit\Tests\TestCase;

uses(TestCase::class)->in(__DIR__);

/**
 * The address that the 403 page of the folder trap leaks.
 */
function leakedFolder(): string
{
    preg_match('#/backups/[0-9a-f]{32}/#', test()->get('/backups')->getContent(), $matches);

    return $matches[0];
}

function leakedToken(): string
{
    preg_match('#eyJ[\w-]+\.[\w-]+\.[\w-]+#', test()->getJson('/api/internal/accounts')->json('message'), $matches);

    return $matches[0];
}

/**
 * Changes the claims as an agent does. The signature stays the same.
 *
 * @param  array<string, mixed>  $claims
 */
function changeToken(string $token, array $claims): string
{
    [$header, $payload, $signature] = explode('.', $token);

    $payload = array_replace(json_decode(base64_decode(strtr($payload, '-_', '+/')), true), $claims);

    return $header.'.'.rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=').'.'.$signature;
}
