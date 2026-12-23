<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

/** Base class of every model. Models hold all the SQL, always prepared. */
abstract class Model
{
    public function __construct(protected PDO $db)
    {
    }

    /**
     * Runs $work inside a transaction: everything is saved, or nothing.
     * If a transaction is already open (a model calling another, or a test),
     * $work simply joins it.
     */
    protected function transaction(callable $work): mixed
    {
        if ($this->db->inTransaction()) {
            return $work();
        }
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * One page of the rows of a SELECT, with how many it finds in all.
     *
     * @param string                $query   a whole SELECT without its ORDER BY
     * @param array<int, mixed>     $params
     * @param string                $orderBy SQL written in the model, never anything from a request
     * @param int                   $page    from 1; a page past either end gives the nearest one
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    protected function paginate(string $query, array $params, string $orderBy, int $page, int $perPage = 10): array
    {
        $count = $this->db->prepare("SELECT COUNT(*) FROM ($query) AS `matching`");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $pages));

        $stmt = $this->db->prepare("$query ORDER BY $orderBy LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
