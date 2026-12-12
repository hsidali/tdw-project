<?php
declare(strict_types=1);

// Dates are Algerian: a call stays open until midnight in Algiers on its
// deadline day, whatever date.timezone php.ini sets (XAMPP: Europe/Berlin).
date_default_timezone_set('Africa/Algiers');

// Autoloader: App\Core\Request -> app/Core/Request.php
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
