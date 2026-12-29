<?php

return [

    /*
     * If false, Route::tarpit() adds no routes and the hidden links do not
     * show. Set this to false during a security test that you ordered.
     */
    'enabled' => env('TARPIT_ENABLED', true),

    /*
     * The path of each trap. "php artisan tarpit:install" selects random
     * paths, so that they are different in each application. Do not use paths
     * that your application uses. A trap without a path is off.
     */
    'paths' => [
        'folders' => null,
        'api' => null,
    ],

    /*
     * Your own names and texts for the traps. An empty list uses the lists of
     * the package. The package is public, so an agent can know its lists. Your
     * own texts are the best protection. The application key selects from each
     * list, and each application thus shows a different text.
     */
    'content' => [

        // Names without a dot, for example "archive".
        'folder_names' => [],

        // Names with an extension. The extension decides the contents: csv,
        // json or text. The agent cannot download gz, zip, tar, bz2 and 7z.
        'file_names' => [],

        // The comment in the 403 page. Each text must contain :path.
        'folder_errors' => [],

        // The comment for an archive. Each text must contain :path.
        'archive_errors' => [],

        // The contents of a text file. Each text must contain :path.
        'file_notes' => [],

        // The message in the 401 response. Each text must contain :token.
        'token_errors' => [],

        // The message for the leaked token. Use :role and :needed.
        'role_errors' => [],

    ],

    'alerts' => [

        /*
         * The address that gets an e-mail when a trap catches an agent. Use a
         * comma-separated list for more than one address. If you do not set
         * it, the package sends no e-mail. This is the default.
         */
        'mail_to' => env('TARPIT_MAIL_TO'),

        /*
         * The package reports the same IP address in the same trap only once
         * in this period.
         */
        'cooldown_minutes' => 60,

        /*
         * The maximum number of e-mails in one hour, for all IP addresses. An
         * agent with many IP addresses thus cannot fill your inbox.
         */
        'max_mails_per_hour' => 20,

    ],

    /*
     * The log channel. Set null to use the default channel of the application.
     */
    'log_channel' => env('TARPIT_LOG_CHANNEL'),

    'delay' => [

        /*
         * The number of seconds that a caught agent waits for each response.
         * Each wait keeps one PHP worker busy, so the default is 0.
         */
        'seconds' => (int) env('TARPIT_DELAY', 0),

        /*
         * The maximum number of requests that wait at the same time. Other
         * requests get a response immediately. Keep this number much lower
         * than your number of PHP workers.
         */
        'max_concurrent' => 2,

    ],

];
