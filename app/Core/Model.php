<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Base class of every model. Models hold all the SQL, always prepared. */
abstract class Model
{
    public function __construct(protected PDO $db)
    {
    }
}
