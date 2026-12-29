<?php

use Bernskiold\LaravelTarpit\Events\AgentCaught;
use Bernskiold\LaravelTarpit\Notifications\AgentCaughtNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;

beforeEach(fn () => Notification::fake());

it('sends one e-mail for each IP address in the cooldown period', function () {
    $url = leakedFolder();

    $this->get($url);
    $this->get($url.'daily');
    Notification::assertSentOnDemandTimes(AgentCaughtNotification::class, 1);

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])->get($url);
    Notification::assertSentOnDemandTimes(AgentCaughtNotification::class, 2);

    $this->travel(61)->minutes();
    $this->get($url);
    Notification::assertSentOnDemandTimes(AgentCaughtNotification::class, 3);
});

it('sends the e-mail to all the addresses', function () {
    $this->get(leakedFolder());

    Notification::assertSentOnDemand(
        AgentCaughtNotification::class,
        fn ($notification, $channels, $notifiable) => array_values($notifiable->routes['mail']) === ['security@example.com', 'erik@example.com'],
    );
});

it('limits the e-mails for all IP addresses together', function () {
    config()->set('tarpit.alerts.max_mails_per_hour', 3);
    $url = leakedFolder();

    foreach (range(1, 5) as $i) {
        $this->withServerVariables(['REMOTE_ADDR' => "203.0.113.{$i}"])->get($url);
    }

    Notification::assertSentOnDemandTimes(AgentCaughtNotification::class, 3);
});

it('sends no e-mail without an address, but dispatches the event', function () {
    config()->set('tarpit.alerts.mail_to', null);
    Event::fake([AgentCaught::class]);

    $this->get(leakedFolder());

    Notification::assertNothingSent();
    Event::assertDispatchedTimes(AgentCaught::class, 1);
});

it('sends the e-mail and answers as usual when a listener fails', function () {
    Event::listen(AgentCaught::class, fn () => throw new RuntimeException('No connection'));

    $this->get(leakedFolder())->assertOk();

    Notification::assertSentOnDemandTimes(AgentCaughtNotification::class, 1);
});

it('does not let the agent put links, HTML or invalid text in the e-mail', function () {
    $this->get(leakedFolder(), ['User-Agent' => "[Log in](https://evil.example) ` <b>x</b> \xff"]);

    Notification::assertSentOnDemand(AgentCaughtNotification::class, function (AgentCaughtNotification $notification, $channels, $notifiable) {
        $html = (string) $notification->toMail($notifiable)->render();

        return ! str_contains($html, 'href="https://evil.example')
            && ! str_contains($html, '<b>x</b>')
            && json_encode(serialize($notification)) !== false;
    });
});

it('makes a caught agent wait only when a slot is free', function () {
    Sleep::fake();
    $url = leakedFolder();

    $this->get($url);
    Sleep::assertNeverSlept();

    config()->set('tarpit.delay', ['seconds' => 5, 'max_concurrent' => 2]);
    $this->get($url);
    $this->get($url);
    Sleep::assertSleptTimes(2);

    Cache::lock('tarpit:delay:0', 60)->get();
    $this->get($url);
    Sleep::assertSleptTimes(3);

    Cache::lock('tarpit:delay:1', 60)->get();
    $this->get($url)->assertOk();
    Sleep::assertSleptTimes(3);
});
