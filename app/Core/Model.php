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
}
