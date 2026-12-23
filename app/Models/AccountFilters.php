<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\QueryString;

/** What the admin asked the list of accounts for. Anything missing or meaningless is no filter. */
final class AccountFilters
{
    public const STATUSES = [
        'active' => 'Actif', 'pending_email' => 'E-mail à confirmer', 'pending_manager' => 'En attente du gestionnaire',
        'rejected' => 'Refusé', 'suspended' => 'Suspendu',
    ];

    private function __construct(
        public readonly string $q,
        public readonly ?string $role,
        public readonly ?string $status,
        public readonly ?int $institutionId,
    ) {
    }

    /**
     * @param array<string, mixed>  $query the request's query string
     * @param array<string, string> $roles the roles the reader may see
     */
    public static function fromQuery(array $query, array $roles): self
    {
        $asked = new QueryString($query);
        return new self(
            mb_substr($asked->text('q'), 0, 100),
            $asked->choice('role', $roles), $asked->choice('status', self::STATUSES), $asked->id('institution'),
        );
    }

    /** @return array<string, string> the filters in use, as query-string parameters */
    public function toQuery(): array
    {
        $query = ['q' => $this->q, 'role' => $this->role, 'status' => $this->status, 'institution' => $this->institutionId];
        return array_map('strval', array_filter($query, fn($value) => $value !== null && $value !== ''));
    }
}
