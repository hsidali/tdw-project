<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * The project lifecycle: the only code that changes a project's state.
 *
 * A holder declares that a project has reached a state, on the day it really
 * happened. The order is draft, preparation, submitted, evaluation: a
 * declaration goes forward and may skip states. The only way back is from
 * preparation to draft. Every declaration writes a history row and an
 * audit-log entry in one transaction.
 */
final class ProjectLifecycle extends Model
{
    private const ORDER = ['draft', 'preparation', 'submitted', 'evaluation'];

    /**
     * The states a project in $from may be declared to, in order.
     *
     * @return string[]
     */
    public static function targets(string $from): array
    {
        $position = array_search($from, self::ORDER, true);
        if ($position === false) {
            return [];
        }
        $targets = array_slice(self::ORDER, $position + 1);
        return $from === 'preparation' ? ['draft', ...$targets] : $targets;
    }

    /**
     * Declares that a project reached $to on $eventDate (YYYY-MM-DD).
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function declare(int $projectId, string $to, string $eventDate, ?string $comment, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if ($eventDate > $now->format('Y-m-d')) {
            return 'La date de l\'événement ne peut pas être dans le futur.';
        }
        return $this->transaction(function () use ($projectId, $to, $eventDate, $comment, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $from = $stmt->fetchColumn();
            if ($from === false || !in_array($to, self::targets($from), true)) {
                return 'Ce changement d\'état n\'est pas permis depuis l\'état actuel du projet.';
            }

            $this->db->prepare('UPDATE `project` SET `status` = ? WHERE `id` = ?')->execute([$to, $projectId]);
            (new StatusHistory($this->db))->addForProject($projectId, 'transition', $from, $to, $now, $actorId, $comment, $eventDate);
            $audit->record('status_change', 'project', $projectId, ['status' => $from], ['status' => $to, 'event_date' => $eventDate]);
            return null;
        });
    }
}
