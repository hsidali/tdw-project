<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * The history of intentions and of projects (table `status_history`): one
 * row per event, belonging to exactly one of the two. MySQL checks it with a
 * CHECK constraint; the two named methods below make the choice explicit.
 */
final class StatusHistory extends Model
{
    /** Records an event of an intention. The event date is today. */
    public function addForIntention(
        int $intentionId,
        string $action,
        ?string $from,
        ?string $to,
        DateTimeImmutable $now,
        int $recordedBy,
        ?string $comment = null,
    ): void {
        $this->add('intention_id', $intentionId, $action, $from, $to, $now, $recordedBy, $comment);
    }

    /** Records an event of a project. The event date is today. */
    public function addForProject(
        int $projectId,
        string $action,
        ?string $from,
        ?string $to,
        DateTimeImmutable $now,
        int $recordedBy,
        ?string $comment = null,
    ): void {
        $this->add('project_id', $projectId, $action, $from, $to, $now, $recordedBy, $comment);
    }

    /** $parentColumn is 'intention_id' or 'project_id': written by the two methods above only. */
    private function add(string $parentColumn, int $parentId, string $action, ?string $from, ?string $to, DateTimeImmutable $now, int $recordedBy, ?string $comment): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `status_history`
                (`$parentColumn`, `action`, `from_status`, `to_status`, `event_date`, `recorded_at`, `recorded_by`, `comment`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $parentId, $action, $from, $to,
            $now->format('Y-m-d'), $now->format('Y-m-d H:i:s'), $recordedBy, $comment,
        ]);
    }
}
