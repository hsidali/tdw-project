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
    // Address of the site, for the links in emails (ends with a slash).
    'base_url'   => 'http://localhost/TDW-Project/',
    // SMTP account for the confirmation emails. With an empty host (or
    // without app/Lib/PHPMailer/) each email is written to 'mail_log' instead.
    'smtp' => [
        'host'       => '',
        'port'       => 587,
        'username'   => '',
        'password'   => '',
        'encryption' => 'tls',
        'from'       => 'no-reply@tdw.local',
        'from_name'  => 'Plateforme TDW',
    ],
    'mail_log'   => dirname(__DIR__) . '/storage/logs/mail.log.php',
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
