<?php
/**
 * Test runner. Run it with XAMPP's PHP from the project root:
 *
 *     C:\xampp\php\php.exe tests\run.php            (every test)
 *     C:\xampp\php\php.exe tests\run.php Home       (only files whose name contains "Home")
 *
 * 1. Drops and rebuilds the TDW_test database from sql/schema.sql and sql/seed.sql.
 * 2. Finds every tests/*Test.php file and every public test* method in it.
 * 3. Runs each test inside a transaction that is rolled back afterwards,
 *    so every test starts from the same seeded database.
 * 4. Prints a pass/fail summary and exits with code 1 if anything failed.
 */
declare(strict_types=1);

// The project sits in htdocs without .htaccess: refuse to run from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use Tests\Support\AssertionFailed;
use Tests\Support\TestCase;
use Tests\Support\TestDatabase;

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/support/bootstrap.php';

$filter = $argv[1] ?? '';

// A warning or notice during a test makes it fail instead of scrolling by.
set_error_handler(function (int $severity, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

// 1. Fresh test database.
try {
    TestDatabase::rebuild();
} catch (Throwable $e) {
    fwrite(STDERR, "Impossible de reconstruire TDW_test : " . $e->getMessage() . PHP_EOL);
    exit(2);
}

// 2. Discovery.
$files = glob(__DIR__ . '/*Test.php') ?: [];
sort($files);
$before = get_declared_classes();
foreach ($files as $file) {
    if ($filter === '' || stripos(basename($file), $filter) !== false) {
        require $file;
    }
}
$testClasses = array_filter(
    array_diff(get_declared_classes(), $before),
    fn(string $class) => is_subclass_of($class, TestCase::class)
);

// 3. Run.
$passed = 0;
$failures = [];
foreach ($testClasses as $class) {
    $methods = array_filter(
        get_class_methods($class),
        fn(string $m) => str_starts_with($m, 'test')
    );
    foreach ($methods as $method) {
        $name = (new ReflectionClass($class))->getShortName() . '::' . $method;
        $test = new $class();
        try {
            $test->setUp();
            $test->$method();
            $passed++;
            echo "\033[32m  PASS\033[0m $name" . PHP_EOL;
        } catch (AssertionFailed $e) {
            $failures[] = [$name, $e->getMessage()];
            echo "\033[31m  FAIL\033[0m $name" . PHP_EOL;
        } catch (Throwable $e) {
            $failures[] = [$name, get_class($e) . ': ' . $e->getMessage()
                . ' (' . $e->getFile() . ':' . $e->getLine() . ')'];
            echo "\033[31m  ERROR\033[0m $name" . PHP_EOL;
        } finally {
            $test->tearDown();
        }
    }
}

// 4. Summary.
echo PHP_EOL;
foreach ($failures as [$name, $message]) {
    echo "\033[31m$name\033[0m" . PHP_EOL . '    ' . $message . PHP_EOL . PHP_EOL;
}
$total = $passed + count($failures);
if ($total === 0) {
    echo "\033[33mAucun test trouvé.\033[0m" . PHP_EOL;
    exit(1);
}
if ($failures) {
    echo "\033[31m" . count($failures) . " échec(s), $passed réussi(s) sur $total.\033[0m" . PHP_EOL;
    exit(1);
}
echo "\033[32mTous les tests passent ($total).\033[0m" . PHP_EOL;
exit(0);
