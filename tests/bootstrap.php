<?php

/*
 * PHPUnit bootstrap: pin the testing environment before Laravel boots.
 *
 * A shell that exports APP_ENV (containers often do) would otherwise make the
 * application boot as "local" during tests, re-enabling CSRF and file sessions.
 */
$environment = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'APP_DEBUG' => 'true',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'SESSION_DRIVER' => 'array',
    'CACHE_STORE' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    'STRIPE_KEY' => 'pk_test_base44',
    'STRIPE_SECRET' => 'sk_test_base44',
    'STRIPE_WEBHOOK_SECRET' => 'whsec_base44_test',
];

foreach ($environment as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

require __DIR__.'/../vendor/autoload.php';
