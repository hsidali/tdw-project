<?php
declare(strict_types=1);

namespace App\Core;

/** Builds the application's URLs: index.php?controller=x&action=y&... */
final class Url
{
    public static function to(string $controller, string $action = 'index', array $params = []): string
    {
        if ($controller === 'home' && $action === 'index' && $params === []) {
            return 'index.php';
        }
        return 'index.php?' . http_build_query(['controller' => $controller, 'action' => $action] + $params);
    }
}
