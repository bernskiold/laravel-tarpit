# Trap AI agents that probe your Laravel application

[![Latest Version on Packagist](https://img.shields.io/packagist/v/bernskiold/laravel-tarpit.svg?style=flat-square)](https://packagist.org/packages/bernskiold/laravel-tarpit)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/bernskiold/laravel-tarpit/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/bernskiold/laravel-tarpit/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/bernskiold/laravel-tarpit/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/bernskiold/laravel-tarpit/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/bernskiold/laravel-tarpit.svg?style=flat-square)](https://packagist.org/packages/bernskiold/laravel-tarpit)

Some AI agents look for weak points in web applications without permission. This package adds traps for them. A trap wastes the time of the agent, and tells you its IP address. The idea comes from [tarpits.ai](https://tarpits.ai).

```php
// routes/web.php
Route::tarpit();
```

## How a trap identifies an agent

Each trap first answers with an error. The error leaks something that looks useful. A person does not see the link to the trap. A usual crawler or scanner gets the error and continues. An AI agent reads the error and uses what it leaks. Only then does the package report the visitor.

| Trap    | Default path            | What it leaks         | What catches the agent                     | What the agent gets                 |
|---------|-------------------------|-----------------------|--------------------------------------------|-------------------------------------|
| Folders | `backups`               | The address of a copy | It opens the address.                      | Folders in folders, without an end. |
| API     | `api/internal/accounts` | A token               | It uses the token, or changes its content. | Pages of accounts, without an end.  |

The package calculates all the contents from the URL and your `APP_KEY`. It stores no contents, and it shows no data from your application. The fake accounts use `example.com` addresses.

A person who reads the source of your pages can also follow the leak. Thus the alert says "probable AI agent".

## Installation

Install the package with Composer:

```bash
composer require bernskiold/laravel-tarpit
```

Add the traps at the top of `routes/web.php`. If your application has a route that accepts all paths, put the traps before it:

```php
Route::tarpit();
```

Make sure that your application does not use the paths of the traps. The folder trap answers for all the paths below `/backups`. To change the paths, see [Configuration](#configuration).

Add the hidden links to your layout, before `</body>`:

```blade
<x-tarpit::links />
```

Tell search engines to ignore the traps. Add these lines to `public/robots.txt`. Agents read this file too, so the lines also lead them to the traps:

```
User-agent: *
Disallow: /backups
Disallow: /api/internal/accounts
```

Set the address that gets the alerts:

```dotenv
TARPIT_MAIL_TO=security@example.com
```

The package sends the e-mails on your default queue.

### Behind a proxy or a load balancer

The alert shows the IP address from `$request->ip()`. Configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) correctly. Otherwise the alert shows the address of your proxy, or an address that the agent invented.

## Alerts

When a trap catches an agent, the package does these steps:

1. It writes a warning to the log.
2. It dispatches the `AgentCaught` event.
3. It sends an e-mail, if you set `TARPIT_MAIL_TO`.

It does this once an hour for each IP address and trap. It sends a maximum of 20 e-mails in an hour.

Listen for the event to send the alert to a different place:

```php
use Bernskiold\LaravelTarpit\Events\AgentCaught;

Event::listen(function (AgentCaught $event) {
    $event->agent->trap;       // Trap::Folders, Trap::LeakedToken or Trap::ForgedToken
    $event->agent->ip;
    $event->agent->method;
    $event->agent->url;
    $event->agent->userAgent;
    $event->agent->caughtAt;
});
```

The package does not block the IP address. A blocked agent leaves the trap, and many people can share one IP address. If you want to block it, do it in your firewall.

## Configuration

```bash
php artisan vendor:publish --tag=tarpit-config
```

| Key                         | Default                 | Purpose                                                         |
|-----------------------------|-------------------------|-----------------------------------------------------------------|
| `enabled`                   | `true`                  | `TARPIT_ENABLED`. Turns all the traps on or off.                |
| `paths.folders`             | `backups`               | The path of the folder trap. `null` turns it off.               |
| `paths.api`                 | `api/internal/accounts` | The path of the API trap. `null` turns it off.                  |
| `alerts.mail_to`            | `null`                  | `TARPIT_MAIL_TO`. One or more addresses, with commas.           |
| `alerts.cooldown_minutes`   | `60`                    | The time between two reports of the same IP address and trap.   |
| `alerts.max_mails_per_hour` | `20`                    | The maximum number of e-mails for all IP addresses.             |
| `log_channel`               | `null`                  | `TARPIT_LOG_CHANNEL`. `null` uses the default channel.          |
| `delay.seconds`             | `0`                     | `TARPIT_DELAY`. The time that a caught agent waits.             |
| `delay.max_concurrent`      | `2`                     | The maximum number of requests that wait at the same time.      |

If you cache your routes, run `php artisan route:cache` again after you change `enabled` or `paths`.

### Delay

Each wait keeps one PHP worker busy. With too many waits, your application cannot answer its users. Thus the delay is off by default, and only two requests can wait at the same time. Keep `max_concurrent` much lower than your number of PHP workers.

### Security tests

A security test that you ordered can also find the traps. Set `TARPIT_ENABLED=false` during the test, or tell the testers about the traps.

## What the package does not do

- It does not stop an attack, and it does not replace your other security.
- It does not harm the computer of the visitor. It sends no archive bombs, memory bombs or code.

## Testing

```bash
composer test
```

## Changelog

Refer to the [CHANGELOG](CHANGELOG.md) for the recent changes.

## Contributing

Refer to [CONTRIBUTING](CONTRIBUTING.md) for the procedure.

## Security Vulnerabilities

Refer to [our security policy](SECURITY.md) for how to report a security vulnerability.

## Credits

- [Erik Bernskiöld](https://bernskiold.com)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Refer to the [License File](LICENSE.md) for more information.
