<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/** A table whose duplicates the admin merges: what used the duplicate uses the record kept, and the duplicate is logically deleted. */
interface Mergeable
{
    /** @return array<int, string> the records to choose from, id => a label precise enough to recognise a duplicate */
    public function mergeChoices(): array;

    /** @return string|null null when done, otherwise why it was refused */
    public function merge(int $keepId, int $duplicateId, int $accountId, DateTimeImmutable $now, AuditLog $audit): ?string;
}
