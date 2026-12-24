<?php
/**
 * Writes the demo data at the end of sql/seed.sql. Run it with XAMPP's PHP:
 *
 *     C:\xampp\php\php.exe tests\demo\build.php
 *
 * 1. Rebuilds TDW_test from the schema and the first part of the seed.
 * 2. Plays story.php in it, through the application (see DemoStory).
 * 3. Writes what the story added or changed after the "DEMO DATA" line of
 *    sql/seed.sql, and its documents in storage/uploads/projects.
 *
 * The TDW database is never touched.
 */
declare(strict_types=1);

// The project sits in htdocs without .htaccess: refuse to run from a browser.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

use Tests\Demo\DemoStory;
use Tests\Support\TestDatabase;

$root = dirname(__DIR__, 2);
require $root . '/app/bootstrap.php';
require $root . '/tests/support/bootstrap.php';
require __DIR__ . '/DemoStory.php';

// Parents before children, so that the foreign keys hold while importing.
const TABLES = ['account', 'email_verification', 'call', 'partner', 'intention', 'project', 'status_history', 'intention_failure_cause',
    'project_failure_cause', 'evaluation_feedback', 'project_partner', 'project_document', 'help_request', 'audit_log'];

/** The rows of a table, without the columns MySQL computes. */
function rows(PDO $db, string $table): array
{
    $columns = $db->query("SHOW COLUMNS FROM `$table` WHERE `Extra` NOT LIKE '%GENERATED%'")->fetchAll(PDO::FETCH_COLUMN);
    return $db->query('SELECT `' . implode('`, `', $columns) . "` FROM `$table` ORDER BY 1, 2")->fetchAll();
}

/** The statements that turn the rows $before into the rows $after. The story never deletes a row that was there before. */
function statements(PDO $db, string $table, array $before, array $after): string
{
    $value = fn(mixed $v): string => $v === null ? 'NULL' : (is_int($v) ? (string) $v : $db->quote((string) $v));
    $old = array_column($before, null, 'id');
    $sql = '';
    $new = [];
    foreach ($after as $row) {
        $known = $old[$row['id'] ?? 0] ?? null;
        if ($known === null) {
            $new[] = '(' . implode(', ', array_map($value, $row)) . ')';
        } elseif ($known !== $row) {
            $changes = array_filter($row, fn(mixed $v, string $column) => $v !== $known[$column], ARRAY_FILTER_USE_BOTH);
            $sql .= "UPDATE `$table` SET " . implode(', ', array_map(fn(string $c) => "`$c` = " . $value($changes[$c]), array_keys($changes))) . " WHERE `id` = {$row['id']};\n";
        }
    }
    if ($new !== []) {
        $sql .= "INSERT INTO `$table` (`" . implode('`, `', array_keys($after[0])) . "`) VALUES\n" . implode(",\n", $new) . ";\n";
    }
    return $sql === '' ? '' : "\n$sql";
}

// 1. The starting point.
TestDatabase::rebuild();
$db = TestDatabase::connect();
$before = [];
foreach (TABLES as $table) {
    $before[$table] = rows($db, $table);
}

// 2. The story.
$files = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tdw_demo_' . bin2hex(random_bytes(4));
mkdir($files);
$story = new DemoStory($db, $files);
(require __DIR__ . '/story.php')($story, $db);
$story->play();

// 3. The seed and the documents.
$seed = $root . '/sql/seed.sql';
[$reference, $oldDemo] = explode(TestDatabase::DEMO_MARKER, file_get_contents($seed)) + [1 => ''];
$sql = rtrim($reference) . "\n\n" . TestDatabase::DEMO_MARKER . "\n-- Written by tests/demo/build.php: change tests/demo/story.php and run it again.\n";
foreach (TABLES as $table) {
    $sql .= statements($db, $table, $before[$table], rows($db, $table));
}
file_put_contents($seed, $sql);

// The files of the previous demo data go: only those, never one that somebody uploaded.
$uploads = $root . '/storage/uploads';
preg_match_all("/'([0-9a-f]{32})'/", $oldDemo, $m);
foreach ($m[1] as $name) {
    array_map('unlink', glob("$uploads/projects/*/$name"));
}
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($files, FilesystemIterator::SKIP_DOTS)) as $file) {
    $target = $uploads . substr($file->getPathname(), strlen($files));
    is_dir(dirname($target)) || mkdir(dirname($target), 0775, true);
    rename($file->getPathname(), $target);
}

foreach (TABLES as $table) {
    printf("%-24s %d\n", $table, count(rows($db, $table)));
}
