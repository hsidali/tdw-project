<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Intentions (table `intention`): an idea a holder has and may need help
 * with. Every change writes a row of the history and an audit-log entry in
 * the same transaction, so the three never disagree.
 */
final class Intention extends Model
{
    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `intention` WHERE `id` = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->typed($row);
    }

    /**
     * An intention with the labels its page shows: type, program, call, institution and holder name.
     *
     * @return array<string, mixed>|null the intention row plus type_label, program_name, call_title, institution_name, holder_name
     */
    public function details(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, t.`label` AS `type_label`, p.`name` AS `program_name`, c.`title` AS `call_title`,
                    n.`name` AS `institution_name`, a.`full_name` AS `holder_name`
             FROM `intention` i
             LEFT JOIN `project_type` t ON t.`id` = i.`project_type_id`
             LEFT JOIN `funding_program` p ON p.`id` = i.`program_id`
             LEFT JOIN `call` c ON c.`id` = i.`call_id`
             JOIN `institution` n ON n.`id` = i.`institution_id`
             JOIN `account` a ON a.`id` = i.`holder_id`
             WHERE i.`id` = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->typed($row);
    }

    /**
     * A holder's own intentions, newest first. Archived ones only when asked.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ownedBy(int $holderId, bool $withArchived): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, t.`label` AS `type_label`, p.`acronym` AS `program_acronym`
             FROM `intention` i
             LEFT JOIN `project_type` t ON t.`id` = i.`project_type_id` AND t.`deleted_at` IS NULL
             LEFT JOIN `funding_program` p ON p.`id` = i.`program_id` AND p.`deleted_at` IS NULL
             WHERE i.`holder_id` = ?' . ($withArchived ? '' : ' AND i.`archived_at` IS NULL') . '
             ORDER BY i.`created_at` DESC, i.`id` DESC'
        );
        $stmt->execute([$holderId]);
        return array_map(fn(array $r) => $this->typed($r), $stmt->fetchAll());
    }

    /**
     * Declares an intention. $values holds the checked form: title, idea,
     * and scope, project_type_id, program_id, call_id (each possibly null).
     *
     * @return int the new intention's id
     */
    public function create(int $holderId, int $institutionId, array $values, DateTimeImmutable $now, AuditLog $audit): int
    {
        return $this->transaction(function () use ($holderId, $institutionId, $values, $now, $audit): int {
            $stmt = $this->db->prepare(
                'INSERT INTO `intention`
                    (`holder_id`, `institution_id`, `title`, `idea`, `scope`, `project_type_id`, `program_id`, `call_id`, `status`, `created_at`)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'open\', ?)'
            );
            $stmt->execute([
                $holderId, $institutionId, $values['title'], $values['idea'],
                $values['scope'], $values['project_type_id'], $values['program_id'], $values['call_id'],
                $now->format('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->lastInsertId();
            (new StatusHistory($this->db))->addForIntention($id, 'create', null, 'open', $now, $holderId);
            $audit->record('create', 'intention', $id, null, ['title' => $values['title'], 'status' => 'open']);
            return $id;
        });
    }

    /**
     * Abandons an open intention. $causes maps each chosen cause id to its
     * free text (null unless it is the "Other" cause); $primaryId is the one
     * main cause. Returns false, changing nothing, when the intention is not
     * open any more.
     *
     * @param array<int, ?string> $causes
     */
    public function abandon(int $id, array $causes, int $primaryId, ?string $note, DateTimeImmutable $now, int $actorId, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $causes, $primaryId, $note, $now, $actorId, $audit): bool {
            if ($this->lockedStatus($id) !== 'open') {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE `intention` SET `status` = \'abandoned\', `abandoned_at` = ?, `abandon_note` = ? WHERE `id` = ?');
            $stmt->execute([$now->format('Y-m-d H:i:s'), $note, $id]);

            $insert = $this->db->prepare(
                'INSERT INTO `intention_failure_cause` (`intention_id`, `cause_id`, `is_primary`, `other_text`) VALUES (?, ?, ?, ?)'
            );
            foreach ($causes as $causeId => $otherText) {
                $insert->execute([$id, $causeId, $causeId === $primaryId ? 1 : 0, $otherText]);
            }

            (new StatusHistory($this->db))->addForIntention($id, 'abandon', 'open', 'abandoned', $now, $actorId, $note);
            $audit->record('status_change', 'intention', $id, ['status' => 'open'], [
                'status' => 'abandoned', 'causes' => array_keys($causes), 'primary_cause' => $primaryId,
            ]);
            return true;
        });
    }

    /**
     * Marks an open intention as converted. Returns false, changing nothing,
     * when it is not open any more (already converted or abandoned).
     */
    public function convert(int $id, DateTimeImmutable $now, int $actorId, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $now, $actorId, $audit): bool {
            if ($this->lockedStatus($id) !== 'open') {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE `intention` SET `status` = \'converted\' WHERE `id` = ?');
            $stmt->execute([$id]);
            (new StatusHistory($this->db))->addForIntention($id, 'convert', 'open', 'converted', $now, $actorId);
            $audit->record('status_change', 'intention', $id, ['status' => 'open'], ['status' => 'converted']);
            return true;
        });
    }

    /**
     * Archives an intention, whatever its status. No cause is needed: an
     * archived intention still counts in every statistic. Returns false when
     * it is already archived.
     */
    public function archive(int $id, DateTimeImmutable $now, int $actorId, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $now, $actorId, $audit): bool {
            $stmt = $this->db->prepare('SELECT `status`, `archived_at` FROM `intention` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row === false || $row['archived_at'] !== null) {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE `intention` SET `archived_at` = ? WHERE `id` = ?');
            $stmt->execute([$now->format('Y-m-d H:i:s'), $id]);
            (new StatusHistory($this->db))->addForIntention($id, 'archive', $row['status'], $row['status'], $now, $actorId);
            $audit->record('archive', 'intention', $id, ['archived_at' => null], ['archived_at' => $now->format('Y-m-d H:i:s')]);
            return true;
        });
    }

    private function lockedStatus(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT `status` FROM `intention` WHERE `id` = ? FOR UPDATE');
        $stmt->execute([$id]);
        $status = $stmt->fetchColumn();
        return $status === false ? null : $status;
    }

    /** Integer columns as integers. */
    private function typed(array $row): array
    {
        foreach (['id', 'holder_id', 'institution_id', 'project_type_id', 'program_id', 'call_id'] as $key) {
            if (isset($row[$key])) {
                $row[$key] = (int) $row[$key];
            }
        }
        return $row;
    }
}
