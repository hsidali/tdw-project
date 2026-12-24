<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\QueryString;

/** What the superadmin asked the audit log for. Anything missing or meaningless is no filter. */
final class AuditFilters
{
    private function __construct(
        /** A username or a full name, or a part of one. */
        public readonly string $q,
        /** `audit_log.action`; not called "action" in the address, which is the name of the page's. */
        public readonly ?string $event,
        public readonly ?string $type,
        public readonly ?int $record,
        /** The first and last days, both included. */
        public readonly ?string $from,
        public readonly ?string $to,
    ) {
    }

    /** @param array<string, mixed> $query the request's query string */
    public static function fromQuery(array $query): self
    {
        $asked = new QueryString($query);
        return new self(
            mb_substr($asked->text('q'), 0, 100),
            $asked->choice('event', AuditTable::ACTIONS), $asked->choice('type', AuditTable::TYPES), $asked->id('record'),
            $asked->day('from'), $asked->day('to'),
        );
    }

    /** @return array<string, string> the filters in use, as query-string parameters */
    public function toQuery(): array
    {
        return array_map('strval', array_filter(get_object_vars($this), fn($value) => $value !== null && $value !== ''));
    }
}
