<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/** Tells the current time. Tests replace it with a clock they can set. */
interface Clock
{
    public function now(): DateTimeImmutable;
}
