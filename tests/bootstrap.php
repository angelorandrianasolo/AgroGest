<?php

/**
 * Bootstrap PHPUnit.
 *
 * Le conteneur Docker définit APP_ENV / DB_CONNECTION / ... dans son environnement.
 * Laravel lit notamment $_SERVER (prioritaire sur putenv), donc phpunit.xml seul ne
 * suffit pas : les tests continuaient à utiliser MySQL et RefreshDatabase vidait la
 * base de développement. On force ici les variables avant le démarrage de Laravel.
 */

$values = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'DB_URL' => '',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'array',
    'BROADCAST_CONNECTION' => 'null',
    'BCRYPT_ROUNDS' => '4',
];

foreach ($values as $key => $value) {
    $_SERVER[$key] = $value;
    $_ENV[$key] = $value;
    putenv("{$key}={$value}");
}

require __DIR__.'/../vendor/autoload.php';
