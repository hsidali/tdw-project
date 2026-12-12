<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Core\Clock;
use DateTimeImmutable;

/** A clock that tests can set to any moment. */
final class FixedClock implements Clock
{
    private DateTimeImmutable $now;

    public function __construct(string $now = '2026-12-01 10:00:00')
    {
        $this->set($now);
    }

    public function set(string $now): void
    {
        $this->now = new DateTimeImmutable($now);
    }

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
