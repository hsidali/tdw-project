<?php
/*
 * Front controller: the only PHP file opened by the browser.
 * It builds the application with its production dependencies, turns the
 * PHP superglobals into a Request, and sends back the Response.
 */
declare(strict_types=1);

use App\Core\Application;
use App\Core\Database;
use App\Core\LogMailer;
use App\Core\Request;
use App\Core\SmtpMailer;
use App\Core\SystemClock;

require __DIR__ . '/app/bootstrap.php';
$config = require __DIR__ . '/config/config.php';

ini_set('display_errors', $config['debug'] ? '1' : '0');

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

try {
    $db = Database::connect($config['db']);
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
    echo 'Base de données indisponible. Vérifiez que MySQL est démarré et que la base TDW est importée.';
    exit;
}

$app = new Application(
    $db,
    // SMTP when configured and PHPMailer is installed, else emails go to the log file.
    SmtpMailer::isAvailable($config['smtp']) ? new SmtpMailer($config['smtp']) : new LogMailer($config['mail_log']),
    new SystemClock(),
    $config['upload_dir'],
    $config,
);

$app->handle(Request::fromGlobals())->send();
