<?php
declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;

/** The real clock, used in production. */
final class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
