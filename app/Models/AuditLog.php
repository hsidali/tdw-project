<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Clock;
use App\Core\Model;
use PDO;

/**
 * The audit log's single recorder. Every write and every security event of
 * the platform goes through record(); nothing else inserts into `audit_log`,
 * and nothing ever updates or deletes its rows.
 *
 * A recorder is bound to one request: who is acting is read when each entry
 * is written (so a login entry already carries the account that just logged
 * in), with the request's IP address and the application's clock.
 */
final class AuditLog extends Model
{
    /** @param \Closure(): ?array $actor Returns the logged-in account, or null. */
    public function __construct(
        PDO $db,
        private Clock $clock,
        private \Closure $actor,
        private string $ip,
    ) {
        parent::__construct($db);
    }

    /**
     * Writes one entry.
     *
     * @param string      $action     login, login_failed, logout, create, update, soft_delete...
     * @param string|null $entityType The kind of record concerned (account, call...).
     * @param array|null  $old        The changed values before, never a password or a hash.
     * @param array|null  $new        The changed values after.
     */
    public function record(string $action, ?string $entityType = null, ?int $entityId = null, ?array $old = null, ?array $new = null): void
    {
        $actor = ($this->actor)();
        $stmt = $this->db->prepare(
            'INSERT INTO `audit_log`
                (`account_id`, `account_role`, `action`, `entity_type`, `entity_id`, `old_values`, `new_values`, `ip`, `created_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $actor['id'] ?? null,
            $actor['role'] ?? null,
            $action,
            $entityType,
            $entityId,
            self::json($old),
            self::json($new),
            $this->ip,
            $this->clock->now()->format('Y-m-d H:i:s'),
        ]);
    }

    private static function json(?array $values): ?string
    {
        return $values === null ? null : json_encode($values, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
