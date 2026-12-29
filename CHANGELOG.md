# Changelog

This file records all the important changes to `laravel-tarpit`.

## Unreleased

- First version.
- The `Route::tarpit()` macro adds the traps.
- The folder trap leaks the address of a copy in a 403 page. Each folder below that address contains more folders.
- The API trap leaks a token in a 401 response. It identifies a visitor that uses the token or changes it.
- The `<x-tarpit::links />` component adds hidden links to the traps.
- The package writes to the log, dispatches `AgentCaught` and sends an e-mail when a trap catches an agent.
- The package reports each IP address and trap once in a cooldown period, and limits the number of e-mails.
- An optional delay makes a caught agent wait. It has a limit, so that it cannot keep all the PHP workers busy.
