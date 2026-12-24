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
 * The funder's decision, archiving, unarchiving and the superadmin's
 * corrections live here too.
 */
final class ProjectLifecycle extends Model
{
    public const NEEDS_PROGRAM = 'Choisissez d\'abord un programme de financement (modifiez le projet) : une soumission en demande un.';

    /** An archive keeps the causes of its state: a correction would contradict them. */
    public const ARCHIVED = 'Ce projet est archivé : désarchivez-le avant de le corriger.';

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

    /**
     * Records the funder's decision on a submitted or evaluated project:
     * 'accepted' (no causes) or 'refused' (at least one cause valid for a
     * refusal, exactly one primary). $feedback, when given, is one evaluator
     * comment or recommendation ['kind' => ..., 'body' => ...] received on the
     * decision date. Nothing is written when anything is refused.
     *
     * @param int[]                                      $causes
     * @param array{kind: string, body: string}|null     $feedback
     * @return string|null null when done, otherwise why it was refused
     */
    public function decide(int $projectId, string $outcome, string $decisionDate, ?string $comment, array $causes, ?int $primary, string $otherText, ?array $feedback, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        if (!in_array($outcome, ['accepted', 'refused'], true)) {
            return 'Choisissez « Accepté » ou « Refusé ».';
        }
        if ($decisionDate > $now->format('Y-m-d')) {
            return 'La date de la décision ne peut pas être dans le futur.';
        }
        if ($comment !== null && mb_strlen($comment) > 2000) {
            return 'Le commentaire ne dépasse pas 2000 caractères.';
        }
        return $this->transaction(function () use ($projectId, $outcome, $decisionDate, $comment, $causes, $primary, $otherText, $feedback, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status`, `submitted_at` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            $from = $project['status'] ?? null;
            if (!in_array($from, ['submitted', 'evaluation'], true)) {
                return 'Seul un projet soumis ou en évaluation peut recevoir une décision.';
            }
            if ($project['submitted_at'] !== null && $decisionDate < $project['submitted_at']) {
                return 'La décision ne peut pas précéder la date de soumission (' . (new DateTimeImmutable($project['submitted_at']))->format('d/m/Y') . ').';
            }
            if ($outcome === 'accepted' && $causes !== []) {
                return 'Une acceptation n\'a pas de cause d\'échec.';
            }
            $stored = [];
            if ($outcome === 'refused') {
                $stored = $this->checkedCauses('refusal', $causes, $primary, $otherText);
                if (is_string($stored)) {
                    return $stored;
                }
            }
            if ($feedback !== null && $feedback['body'] !== '') {
                $error = (new EvaluationFeedback($this->db))->add($projectId, $feedback['kind'], $feedback['body'], $decisionDate, $now, $actorId, $audit);
                if ($error !== null) {
                    return $error;
                }
            }

            $this->db->prepare('UPDATE `project` SET `status` = ?, `decision_date` = ? WHERE `id` = ?')->execute([$outcome, $decisionDate, $projectId]);
            $this->storeCauses($projectId, 'refusal', $stored, $primary);
            (new StatusHistory($this->db))->addForProject($projectId, 'transition', $from, $outcome, $now, $actorId, $comment, $decisionDate);
            $audit->record('status_change', 'project', $projectId, ['status' => $from], [
                'status' => $outcome, 'decision_date' => $decisionDate, 'causes' => array_keys($stored), 'primary_cause' => $primary,
            ]);
            return null;
        });
    }

    /**
     * Archives a project at any stage. One that was never submitted (draft or
     * preparation) needs at least one non-submission cause, exactly one primary.
     *
     * @param int[] $causes
     * @return string|null null when done, otherwise why it was refused
     */
    public function archive(int $projectId, array $causes, ?int $primary, string $otherText, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($projectId, $causes, $primary, $otherText, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status`, `archived_at` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            if ($project === false || $project['archived_at'] !== null) {
                return 'Ce projet est déjà archivé.';
            }
            $stored = [];
            if (in_array($project['status'], ['draft', 'preparation'], true)) {
                $stored = $this->checkedCauses('non_submission', $causes, $primary, $otherText);
                if (is_string($stored)) {
                    return $stored;
                }
            }

            $when = $now->format('Y-m-d H:i:s');
            $this->db->prepare('UPDATE `project` SET `archived_at` = ?, `archived_by` = ? WHERE `id` = ?')->execute([$when, $actorId, $projectId]);
            $this->storeCauses($projectId, 'non_submission', $stored, $primary);
            (new StatusHistory($this->db))->addForProject($projectId, 'archive', $project['status'], $project['status'], $now, $actorId);
            $audit->record('archive', 'project', $projectId, ['archived_at' => null], [
                'archived_at' => $when, 'causes' => array_keys($stored), 'primary_cause' => $stored === [] ? null : $primary,
            ]);
            return null;
        });
    }

    /** @return string|null null when done, otherwise why it was refused */
    public function unarchive(int $projectId, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($projectId, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status`, `archived_at` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            if ($project === false || $project['archived_at'] === null) {
                return 'Ce projet n\'est pas archivé.';
            }
            if ($this->usesDeletedReference($projectId)) {
                return 'Le compte du porteur, ou un type, un programme, un appel ou une cause d\'échec de ce projet, a été supprimé depuis : il reste archivé.';
            }
            $this->db->prepare('UPDATE `project` SET `archived_at` = NULL, `archived_by` = NULL WHERE `id` = ?')->execute([$projectId]);
            // The non-submission causes explained this archive: the history and audit log keep them.
            $this->db->prepare('DELETE FROM `project_failure_cause` WHERE `project_id` = ? AND `context` = \'non_submission\'')->execute([$projectId]);
            (new StatusHistory($this->db))->addForProject($projectId, 'unarchive', $project['status'], $project['status'], $now, $actorId);
            $audit->record('unarchive', 'project', $projectId, ['archived_at' => $project['archived_at']], ['archived_at' => null]);
            return null;
        });
    }

    /**
     * Corrects a project after a mistake nobody else can undo. The superadmin
     * gives it any state, whatever the usual moves, or other dates or causes in
     * the state it has. What a state implies stays true, because the statistics
     * count from it: past preparation a project has a program and a submission
     * date, decided it has a decision date, refused it has its causes; a date or
     * a cause its state has no use for is erased. The audit log keeps them.
     *
     * @param array{status: string, submitted_at: ?string, decision_date: ?string} $asked the dates as YYYY-MM-DD, null when missing or not a day
     * @param int[] $causes
     * @return string|null null when done, otherwise why it was refused
     */
    public function correct(int $projectId, array $asked, array $causes, ?int $primary, string $otherText, string $reason, DateTimeImmutable $now, int $actorId, AuditLog $audit): ?string
    {
        $to = $asked['status'];
        $submitted = in_array($to, ['submitted', 'evaluation', 'accepted', 'refused'], true);
        $decided = in_array($to, ['accepted', 'refused'], true);
        $submittedAt = $submitted ? $asked['submitted_at'] : null;
        $decisionDate = $decided ? $asked['decision_date'] : null;
        $error = match (true) {
            !$submitted && !in_array($to, ['draft', 'preparation'], true) => 'Choisissez l\'état du projet.',
            $submitted && $submittedAt === null => 'Donnez une date de soumission valide.',
            $decided && $decisionDate === null => 'Donnez une date de la décision valide.',
            max($submittedAt, $decisionDate) > $now->format('Y-m-d') => 'Une date ne peut pas être dans le futur.',
            $decided && $decisionDate < $submittedAt => 'La décision ne peut pas précéder la soumission.',
            $reason === '' => 'Indiquez le motif de la correction.',
            mb_strlen($reason) > 2000 => 'Le motif ne dépasse pas 2000 caractères.',
            default => null,
        };
        if ($error !== null) {
            return $error;
        }
        return $this->transaction(function () use ($projectId, $to, $submitted, $submittedAt, $decisionDate, $causes, $primary, $otherText, $reason, $now, $actorId, $audit): ?string {
            $stmt = $this->db->prepare('SELECT `status`, `submitted_at`, `decision_date`, `program_id`, `archived_at` FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$projectId]);
            $project = $stmt->fetch();
            if ($project === false || $project['archived_at'] !== null) {
                return self::ARCHIVED;
            }
            if ($submitted && $project['program_id'] === null) {
                return 'Une soumission demande un programme de financement, et ce projet n\'en a pas : le porteur ou son gestionnaire doit d\'abord en choisir un.';
            }
            $stored = $to === 'refused' ? $this->checkedCauses('refusal', $causes, $primary, $otherText) : [];
            if (is_string($stored)) {
                return $stored;
            }
            ksort($stored);

            $old = array_intersect_key($project, ['status' => 1, 'submitted_at' => 1, 'decision_date' => 1]);
            $new = ['status' => $to, 'submitted_at' => $submittedAt, 'decision_date' => $decisionDate];
            $was = (new FailureCause($this->db))->refusalOf($projectId);
            $is = ['causes' => $stored, 'primary' => $stored === [] ? null : $primary];
            if ($old === $new && $was === $is) {
                return 'Rien ne change : ce projet est déjà dans cet état, avec ces dates et ces causes.';
            }

            // updated_at stays: it says when the holder last worked on it (see Project::needingFollowUp).
            $this->db->prepare('UPDATE `project` SET `status` = ?, `submitted_at` = ?, `decision_date` = ?, `updated_at` = `updated_at` WHERE `id` = ?')
                ->execute([...array_values($new), $projectId]);
            $this->db->prepare('DELETE FROM `project_failure_cause` WHERE `project_id` = ? AND `context` = \'refusal\'')->execute([$projectId]);
            $this->storeCauses($projectId, 'refusal', $stored, $primary);
            (new StatusHistory($this->db))->addForProject($projectId, 'correction', $project['status'], $to, $now, $actorId, $reason);
            $audit->record('correction', 'project', $projectId,
                $old + ['causes' => array_keys($was['causes']), 'primary_cause' => $was['primary']],
                $new + ['causes' => array_keys($stored), 'primary_cause' => $is['primary'], 'reason' => $reason]);
            return null;
        });
    }

    /** Deleting reference data or an account only looks at active projects, so an archived one may have lost some. */
    private function usesDeletedReference(int $projectId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM `project` pr
             JOIN `account` a ON a.`id` = pr.`holder_id`
             JOIN `project_type` t ON t.`id` = pr.`project_type_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id`
             LEFT JOIN `call` c ON c.`id` = pr.`call_id`
             WHERE pr.`id` = ? AND (a.`deleted_at` IS NOT NULL OR t.`deleted_at` IS NOT NULL OR p.`deleted_at` IS NOT NULL OR c.`deleted_at` IS NOT NULL OR EXISTS (
                SELECT 1 FROM `project_failure_cause` pc JOIN `failure_cause` f ON f.`id` = pc.`cause_id`
                WHERE pc.`project_id` = pr.`id` AND pc.`context` = \'refusal\' AND f.`deleted_at` IS NOT NULL))'
        );
        $stmt->execute([$projectId]);
        return $stmt->fetchColumn() !== false;
    }

    private function lockedStatus(int $projectId): ?string
    {
        $stmt = $this->db->prepare('SELECT `status` FROM `project` WHERE `id` = ? FOR UPDATE');
        $stmt->execute([$projectId]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : $status;
    }

    /**
     * Checks the chosen causes against those valid in $context.
     *
     * @param int[] $chosen
     * @return array<int, ?string>|string the cause ids with the free text of the "Other" one, or why they were refused
     */
    private function checkedCauses(string $context, array $chosen, ?int $primary, string $otherText): array|string
    {
        if ($chosen === []) {
            return $context === 'refusal' ? 'Choisissez au moins une cause de refus.' : 'Choisissez au moins une cause pour archiver un projet jamais soumis.';
        }
        $valid = (new FailureCause($this->db))->forContext($context);
        $stored = [];
        foreach ($chosen as $causeId) {
            if (!isset($valid[$causeId])) {
                return 'Une des causes choisies ne s\'applique pas ici.';
            }
            $stored[$causeId] = $valid[$causeId]['is_other'] ? $otherText : null;
            if ($valid[$causeId]['is_other'] && $otherText === '') {
                return 'Précisez l\'autre cause.';
            }
        }
        if ($primary === null || !array_key_exists($primary, $stored)) {
            return 'Désignez exactement une des causes choisies comme principale.';
        }
        if (mb_strlen($otherText) > 500) {
            return 'Le texte de l\'autre cause ne dépasse pas 500 caractères.';
        }
        return $stored;
    }

    /** @param array<int, ?string> $causes */
    private function storeCauses(int $projectId, string $context, array $causes, ?int $primary): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO `project_failure_cause` (`project_id`, `cause_id`, `context`, `is_primary`, `other_text`) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($causes as $causeId => $otherText) {
            $insert->execute([$projectId, $causeId, $context, $causeId === $primary ? 1 : 0, $otherText]);
        }
    }
}
