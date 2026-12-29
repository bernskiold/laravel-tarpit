# Changelog

This file records all the important changes to `laravel-tarpit`.

## 1.0.0 - 2026-12-29

First release.

- The `Route::tarpit()` macro adds the traps.
- The folder trap leaks the address of a copy in a 403 page. Each folder below that address contains more folders.
- The API trap leaks a token in a 401 response. It identifies a visitor that uses the token or changes it.
- The `<x-tarpit::links />` component adds hidden links to the traps.
- The package writes to the log and dispatches `AgentCaught` when a trap catches an agent. It can also send an e-mail.
- The package reports each IP address and trap once in a cooldown period, and limits the number of e-mails.
- An optional delay makes a caught agent wait. It has a limit, so that it cannot keep all the PHP workers busy.
- `tarpit:install` writes the configuration with random paths for the traps.
- The application key selects the names, the texts and the formats of the traps, so that each application looks different. `content` in the configuration adds your own names and texts.
- The package sends no e-mail by default.

Supports PHP 8.2–8.6 and Laravel 12–13.
