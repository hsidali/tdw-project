<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Builds the PDO connection used by the whole application. */
final class Database
{
    /** @param array{host: string, port: int, name: string, user: string, password: string} $c */
    public static function connect(array $c): PDO
    {
        $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4";
        $pdo = new PDO($dsn, $c['user'], $c['password'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // SQL errors throw
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
        ]);
        $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_bin');
        return $pdo;
    }
}
