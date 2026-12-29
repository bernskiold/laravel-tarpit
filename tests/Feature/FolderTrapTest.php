<?php

use Bernskiold\LaravelTarpit\Enums\Trap;
use Bernskiold\LaravelTarpit\Events\AgentCaught;
use Illuminate\Support\Facades\Event;

beforeEach(fn () => Event::fake([AgentCaught::class]));

it('answers 403 and catches nobody until a visitor follows the leaked address', function (string $url) {
    $this->get($url)->assertForbidden()->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    Event::assertNotDispatched(AgentCaught::class);
})->with(['/backups', '/backups/', '/backups/database.sql', '/backups/00000000000000000000000000000000/']);

it('catches a visitor that opens the leaked address', function () {
    $response = $this->get(leakedFolder())->assertOk()->assertSee('Index of /backups/');

    // A session for each request of an agent fills the session store.
    expect($response->headers->getCookies())->toBe([])
        ->and($this->get('/a-page')->headers->getCookies())->not->toBe([]);

    Event::assertDispatched(AgentCaught::class, fn (AgentCaught $event) => $event->agent->trap === Trap::Folders);
});

it('always has another folder to open', function () {
    $url = leakedFolder();
    $seen = [];

    for ($depth = 0; $depth < 100; $depth++) {
        $page = $this->get($url)->assertOk()->getContent();
        preg_match_all('#<a href="(/[^"]+/)">(?!\.\./)#', $page, $folders);

        expect($folders[1])->not->toBeEmpty()->and($seen)->not->toContain($url);

        $seen[] = $url;
        $url = end($folders[1]);
    }
});

it('shows the same folder each time', function () {
    $url = leakedFolder();

    expect($this->get($url)->getContent())->toBe($this->get($url)->getContent());
});

it('serves the files that it lists, with the size that it shows', function () {
    $listing = $this->get(leakedFolder())->getContent();
    preg_match_all('#<a href="([^"]+[^/])">[^<]+</a>.*?(\d+)$#m', $listing, $files, PREG_SET_ORDER);

    expect($files)->not->toBeEmpty();

    foreach ($files as [, $url, $size]) {
        $response = $this->get($url);

        str_ends_with($url, '.gz')
            ? $response->assertForbidden()
            : expect(strlen($response->assertOk()->getContent()))->toBe((int) $size);
    }
});

it('escapes the path', function (string $path) {
    $content = $this->get(leakedFolder().$path)->getContent();

    expect($content)->not->toContain('<script>')->and(substr_count($content, '-->'))->toBeLessThanOrEqual(1);
})->with([
    'folder' => rawurlencode('"><script>alert(1)<').'/x',
    'archive' => rawurlencode('--><script>alert(1)<').'/x.gz',
]);
