<?php
declare(strict_types=1);

namespace Tests\Support;

use PDO;
use RuntimeException;

/**
 * The TDW_test database. The production database TDW is never touched:
 * the CREATE DATABASE and USE lines of the SQL files are dropped and
 * every statement runs inside TDW_test instead.
 *
 * Server address: 127.0.0.1:3306 by default, overridable with the
 * TDW_DB_HOST and TDW_DB_PORT environment variables.
 */
final class TestDatabase
{
    public const NAME = 'TDW_test';

    public static function config(): array
    {
        return [
            'host'     => getenv('TDW_DB_HOST') ?: '127.0.0.1',
            'port'     => (int) (getenv('TDW_DB_PORT') ?: 3306),
            'name'     => self::NAME,
            'user'     => 'root',
            'password' => '',
        ];
    }

    /** Drops TDW_test and rebuilds it from sql/schema.sql then sql/seed.sql. */
    public static function rebuild(): void
    {
        $c = self::config();
        $pdo = new PDO(
            "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4",
            $c['user'],
            $c['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec('DROP DATABASE IF EXISTS `' . self::NAME . '`');
        $pdo->exec('CREATE DATABASE `' . self::NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_bin');
        $pdo->exec('USE `' . self::NAME . '`');

        $root = dirname(__DIR__, 2) . '/sql/';
        foreach (['schema.sql', 'seed.sql'] as $file) {
            foreach (self::statements($root . $file) as $sql) {
                try {
                    $pdo->exec($sql);
                } catch (\PDOException $e) {
                    throw new RuntimeException("$file: " . $e->getMessage() . "\n" . $sql, 0, $e);
                }
            }
        }
    }

    /**
     * Splits an SQL file into statements. A statement ends with ";" at the
     * end of a line. CREATE DATABASE and USE statements are skipped.
     *
     * @return string[]
     */
    private static function statements(string $path): array
    {
        $sql = file_get_contents($path);
        if ($sql === false) {
            throw new RuntimeException("Fichier introuvable : $path");
        }
        // Drop comment lines so they don't hide the start of a statement.
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $statements = [];
        foreach (preg_split('/;\s*$/m', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '' || preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            $statements[] = $statement;
        }
        return $statements;
    }

    /** A connection to TDW_test, configured like the production one. */
    public static function connect(): PDO
    {
        return \App\Core\Database::connect(self::config());
    }
}
