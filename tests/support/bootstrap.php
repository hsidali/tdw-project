<?php
declare(strict_types=1);

// Autoloader for the test helpers: Tests\Support\Foo -> tests/support/Foo.php
spl_autoload_register(function (string $class): void {
    $prefix = 'Tests\\Support\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/' . substr($class, strlen($prefix)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
