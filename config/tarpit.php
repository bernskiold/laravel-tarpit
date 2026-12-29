<?php

return [

    /*
     * If false, Route::tarpit() adds no routes and the hidden links do not
     * show. Set this to false during a security test that you ordered.
     */
    'enabled' => env('TARPIT_ENABLED', true),

    /*
     * The path of each trap. Select paths that your application does not use.
     * Set null to turn off a trap.
     */
    'paths' => [
        'folders' => 'backups',
        'api' => 'api/internal/accounts',
    ],

    'alerts' => [

        /*
         * The address that gets an e-mail when a trap catches an agent. Use a
         * comma-separated list for more than one address. If you do not set
         * it, the package sends no e-mail.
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
