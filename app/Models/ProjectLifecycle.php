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
 * preparation to draft. Declaring a submission needs a funding program and
 * freezes the project (Project::update refuses it). A submission declared by
 * mistake can be cancelled while the project is still "submitted". Every
 * declaration writes a history row and an audit-log entry in one transaction.
 */
final class ProjectLifecycle extends Model
{
    public const NEEDS_PROGRAM = 'Choisissez d\'abord un programme de financement (modifiez le projet) : une soumission en demande un.';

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
            $stmt = $this->db->prepare('SELECT `status`, `program_id` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            $from = $project['status'] ?? '';
            if (!in_array($to, self::targets($from), true)) {
                return 'Ce changement d\'état n\'est pas permis depuis l\'état actuel du projet.';
            }

            // Going past "preparation" is a submission: it needs a program and gives the submission date.
            $submitting = in_array($from, ['draft', 'preparation'], true) && in_array($to, ['submitted', 'evaluation'], true);
            if ($submitting && $project['program_id'] === null) {
                return self::NEEDS_PROGRAM;
            }

            $this->db->prepare('UPDATE `project` SET `status` = ?' . ($submitting ? ', `submitted_at` = ?' : '') . ' WHERE `id` = ?')
                ->execute($submitting ? [$to, $eventDate, $projectId] : [$to, $projectId]);
            (new StatusHistory($this->db))->addForProject($projectId, 'transition', $from, $to, $now, $actorId, $comment, $eventDate);
            $audit->record('status_change', 'project', $projectId, ['status' => $from], ['status' => $to, 'event_date' => $eventDate]);
            return null;
        });
    }

    /**
     * Cancels a submission declared by mistake: the project goes back to
     * preparation and loses its submission date. The reason stays in the history.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function cancelSubmission(int $projectId, string $reason, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if ($reason === '') {
            return 'Indiquez le motif de l\'annulation.';
        }
        if (mb_strlen($reason) > 2000) {
            return 'Le motif ne dépasse pas 2000 caractères.';
        }
        return $this->transaction(function () use ($projectId, $reason, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status`, `submitted_at` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            if ($project === false || $project['status'] !== 'submitted') {
                return 'Seule une soumission encore en attente peut être annulée.';
            }

            $this->db->prepare('UPDATE `project` SET `status` = \'preparation\', `submitted_at` = NULL WHERE `id` = ?')->execute([$projectId]);
            (new StatusHistory($this->db))->addForProject($projectId, 'cancel_declaration', 'submitted', 'preparation', $now, $actorId, $reason);
            $audit->record('cancel_declaration', 'project', $projectId, ['status' => 'submitted', 'submitted_at' => $project['submitted_at']], ['status' => 'preparation', 'submitted_at' => null, 'reason' => $reason]);
            return null;
        });
    }
}
