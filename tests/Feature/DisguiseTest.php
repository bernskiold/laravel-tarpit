<?php

use Illuminate\Support\Facades\Blade;

/**
 * What an agent sees in an application, without the secret address, the token
 * and the numbers. These are different even if all the texts are the same.
 *
 * @return array<string, string>
 */
function appearance(string $key): array
{
    config()->set('app.key', $key);

    $folder = leakedFolder();
    preg_match_all('#>([^<]+)</a>#', test()->get($folder)->getContent(), $names);

    return [
        'folder error' => str_replace($folder, '', test()->get('/backups')->getContent()),
        'token error' => str_replace(leakedToken(), '', test()->getJson('/api/internal/accounts')->getContent()),
        'token' => implode(',', array_keys(json_decode(base64_decode(explode('.', leakedToken())[1]), true))),
        'names' => implode(',', $names[1]),
        'links' => Blade::render('<x-tarpit::links />'),
    ];
}

it('looks different in each application, and the same each time in one application', function () {
    $applications = collect(range(1, 20))->map(fn (int $number) => appearance("key-{$number}"));

    expect(appearance('key-1'))->toBe($applications[0]);

    foreach (array_keys($applications[0]) as $part) {
        expect($applications->pluck($part)->unique()->count())->toBeGreaterThan(3, $part);
    }
});

it('uses the names and the texts of the application', function () {
    config()->set('tarpit.content', [
        'folder_names' => ['kunder'],
        'file_names' => ['lista.txt'],
        'folder_errors' => ['Flyttad till :path'],
        'file_notes' => ['Se :path'],
        'token_errors' => ['Nyckel: :token'],
    ]);

    $folder = leakedFolder();

    $this->get('/backups')->assertSee("<!-- Flyttad till {$folder} -->", false);
    $this->get($folder)->assertSee('>kunder/</a>', false)->assertSee('>lista.txt</a>', false);
    expect($this->get($folder.'lista.txt')->getContent())->toStartWith('Se '.$folder)
        ->and($this->getJson('/api/internal/accounts')->json('message'))->toBe('Nyckel: '.leakedToken());
});
