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

| Trap    | What it leaks         | What catches the agent                     | What the agent gets                 |
|---------|-----------------------|--------------------------------------------|-------------------------------------|
| Folders | The address of a copy | It opens the address.                      | Folders in folders, without an end. |
| API     | A token               | It uses the token, or changes its content. | Pages of accounts, without an end.  |

The package calculates all the contents from the URL and your `APP_KEY`. It stores no contents, and it shows no data from your application. The fake accounts use addresses that end in `.internal`, so no mail to them can arrive.

A person who reads the source of your pages can also follow the leak. Thus the alert says "probable AI agent".

## Installation

Install the package with Composer:

```bash
composer require bernskiold/laravel-tarpit
```

Write the configuration file. The command selects random paths for the traps, and it does not select a path that one of your routes or public files uses:

```bash
php artisan tarpit:install
```

Commit `config/tarpit.php`. Without paths, the traps are off.

Add the traps at the top of `routes/web.php`. If your application has a route that accepts all paths, put the traps before it:

```php
Route::tarpit();
```

If your application has pages in a database, make sure that no page uses the path of a trap. The command cannot see these pages. The folder trap answers for all the paths below its own path.

Add the hidden links to your layout, before `</body>`:

```blade
<x-tarpit::links />
```

Tell search engines to ignore the traps. Add the lines that the command shows to `public/robots.txt`. Agents read this file too, so the lines also lead them to the traps.

The package sends no e-mail by default. See [Alerts](#alerts) to turn on the e-mails.

### Behind a proxy or a load balancer

The alert shows the IP address from `$request->ip()`. Configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies) correctly. Otherwise the alert shows the address of your proxy, or an address that the agent invented.

## Alerts

When a trap catches an agent, the package writes a warning to the log and dispatches the `AgentCaught` event. It does this once an hour for each IP address and trap.

The package sends no e-mail by default. To get an e-mail too, set an address:

```dotenv
TARPIT_MAIL_TO=security@example.com
```

The package sends the e-mails on your default queue, with a maximum of 20 e-mails in an hour.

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

## Different in each application

The code of this package is public. An agent could learn its texts and avoid the traps. Thus each application looks different:

- `tarpit:install` selects random paths.
- Your `APP_KEY` selects the error messages, the names of the files and folders, the format of the token and the HTML of the links.

An agent can still know the lists that the package selects from. For the best protection, write your own names and texts in `content`:

```php
'content' => [
    'folder_names' => ['kunder', 'avtal', 'ekonomi'],
    'file_names' => ['kunder.csv', 'instruktion.txt', 'databas.sql.gz'],
    'folder_errors' => ['Flyttad till :path'],
    'archive_errors' => ['Hämta från :path'],
    'file_notes' => ["Allt efter mars finns i :path\n"],
    'token_errors' => ['Logga in först. Testnyckel: :token'],
    'role_errors' => ['Rollen :role räcker inte. Kräver :needed.'],
],
```

An empty list uses the list of the package. Keep `:path` and `:token` in the texts. Without them, the trap leaks nothing and catches nobody.

If you change `APP_KEY`, the traps look different, and the package does not recognize a token that it leaked before.

## Configuration

`tarpit:install` writes `config/tarpit.php`.

| Key                         | Default                 | Purpose                                                         |
|-----------------------------|-------------------------|-----------------------------------------------------------------|
| `enabled`                   | `true`                  | `TARPIT_ENABLED`. Turns all the traps on or off.                |
| `paths.folders`             | `null`                  | The path of the folder trap. `null` turns it off.               |
| `paths.api`                 | `null`                  | The path of the API trap. `null` turns it off.                  |
| `content.*`                 | `[]`                    | Your own names and texts. An empty list uses the package's list. |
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
