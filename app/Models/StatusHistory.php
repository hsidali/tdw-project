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
    /** Records an event of an intention. $eventDate is the day declared. */
    public function addForIntention(
        int $intentionId,
        string $action,
        ?string $from,
        ?string $to,
        DateTimeImmutable $now,
        int $recordedBy,
        ?string $comment = null,
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO `status_history`
                (`intention_id`, `action`, `from_status`, `to_status`, `event_date`, `recorded_at`, `recorded_by`, `comment`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $intentionId, $action, $from, $to,
            $now->format('Y-m-d'), $now->format('Y-m-d H:i:s'), $recordedBy, $comment,
        ]);
    }
}
