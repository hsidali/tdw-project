<?php
/*
 * Production configuration (XAMPP). Values required by the brief:
 * database TDW, user root, empty password.
 *
 * To change a value on one machine only (for example the MySQL port),
 * create config/config.local.php returning an array with just the keys
 * to override. That file is not committed.
 */
declare(strict_types=1);

$config = [
    'debug' => false,
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'TDW',
        'user'     => 'root',
        'password' => '',
    ],
    'upload_dir' => dirname(__DIR__) . '/storage/uploads',
    'mail_log'   => dirname(__DIR__) . '/storage/logs/mail.log.php',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
