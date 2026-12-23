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

    /** Records an event of a project. The event date is today unless $eventDate (YYYY-MM-DD) says otherwise. */
    public function addForProject(
        int $projectId,
        string $action,
        ?string $from,
        ?string $to,
        DateTimeImmutable $now,
        int $recordedBy,
        ?string $comment = null,
        ?string $eventDate = null,
    ): void {
        $this->add('project_id', $projectId, $action, $from, $to, $now, $recordedBy, $comment, $eventDate);
    }

    /**
     * The history of a project, in the order of the events.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forProject(int $projectId): array
    {
        return $this->forParent('project_id', $projectId);
    }

    /**
     * The history of an intention, in the order of the events.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forIntention(int $intentionId): array
    {
        return $this->forParent('intention_id', $intentionId);
    }

    /** $parentColumn is 'intention_id' or 'project_id': written by the two methods above only. */
    private function forParent(string $parentColumn, int $parentId): array
    {
        $stmt = $this->db->prepare(
            // The superadmin's account is hidden from everyone, its name included.
            "SELECT h.*, IF(a.`role` = 'superadmin', 'Administration de la plateforme', a.`full_name`) AS `author`
             FROM `status_history` h JOIN `account` a ON a.`id` = h.`recorded_by`
             WHERE h.`$parentColumn` = ? ORDER BY h.`event_date`, h.`id`"
        );
        $stmt->execute([$parentId]);
        return $stmt->fetchAll();
    }

    /** $parentColumn is 'intention_id' or 'project_id': written by the two methods above only. */
    private function add(string $parentColumn, int $parentId, string $action, ?string $from, ?string $to, DateTimeImmutable $now, int $recordedBy, ?string $comment, ?string $eventDate = null): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `status_history`
                (`$parentColumn`, `action`, `from_status`, `to_status`, `event_date`, `recorded_at`, `recorded_by`, `comment`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $parentId, $action, $from, $to,
            $eventDate ?? $now->format('Y-m-d'), $now->format('Y-m-d H:i:s'), $recordedBy, $comment,
        ]);
    }
}
