<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Projects (table `project`). Every change writes a row of the history (when
 * the status moves) and an audit-log entry in the same transaction.
 */
final class Project extends Model
{
    /** The columns a holder fills in, in the order of the form. */
    public const FIELDS = [
        'title', 'summary', 'scope', 'project_type_id', 'program_id', 'call_id', 'other_call_name',
        'estimated_budget', 'currency', 'start_date', 'end_date', 'team_note',
    ];

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `project` WHERE `id` = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->typed($row);
    }

    /**
     * The labels a project's page shows next to its columns: type, program, call,
     * institution, its region, and the holder's name. Null when there is no such project.
     *
     * @return array<string, mixed>|null the project row plus type_label, program_name, program_acronym, call_title, call_year, institution_name, region_name, holder_name
     */
    public function details(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pr.*, t.`label` AS `type_label`, p.`name` AS `program_name`, p.`acronym` AS `program_acronym`,
                    c.`title` AS `call_title`, c.`year` AS `call_year`,
                    i.`name` AS `institution_name`, r.`name` AS `region_name`, a.`full_name` AS `holder_name`
             FROM `project` pr
             JOIN `project_type` t ON t.`id` = pr.`project_type_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id`
             LEFT JOIN `call` c ON c.`id` = pr.`call_id`
             JOIN `institution` i ON i.`id` = pr.`institution_id`
             JOIN `region` r ON r.`id` = i.`region_id`
             JOIN `account` a ON a.`id` = pr.`holder_id`
             WHERE pr.`id` = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : $this->typed($row);
    }

    /**
     * A holder's own projects, newest first. Archived ones only when asked.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ownedBy(int $holderId, bool $withArchived): array
    {
        $stmt = $this->db->prepare(
            'SELECT pr.*, t.`label` AS `type_label`, p.`acronym` AS `program_acronym`
             FROM `project` pr
             LEFT JOIN `project_type` t ON t.`id` = pr.`project_type_id` AND t.`deleted_at` IS NULL
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id` AND p.`deleted_at` IS NULL
             WHERE pr.`holder_id` = ?' . ($withArchived ? '' : ' AND pr.`archived_at` IS NULL') . '
             ORDER BY pr.`created_at` DESC, pr.`id` DESC'
        );
        $stmt->execute([$holderId]);
        return array_map(fn(array $r) => $this->typed($r), $stmt->fetchAll());
    }

    /**
     * Creates a project at $status ('draft', 'preparation' or 'submitted': the last one is
     * submitted today, so its submission date is today). $values holds
     * the checked form (see FIELDS). With $intentionId the intention becomes
     * `converted` in the same transaction.
     *
     * @return int|null the new project's id, or null (nothing saved) when the
     *                  intention is not open any more
     */
    public function create(int $holderId, int $institutionId, string $status, array $values, ?int $intentionId, DateTimeImmutable $now, AuditLog $audit): ?int
    {
        return $this->transaction(function () use ($holderId, $institutionId, $status, $values, $intentionId, $now, $audit): ?int {
            if ($intentionId !== null && !(new Intention($this->db))->convert($intentionId, $now, $holderId, $audit)) {
                return null;
            }
            $columns = array_merge(['intention_id', 'holder_id', 'institution_id', 'status', 'created_at', 'submitted_at'], self::FIELDS);
            $stmt = $this->db->prepare(
                'INSERT INTO `project` (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
            );
            $stmt->execute(array_merge(
                [$intentionId, $holderId, $institutionId, $status, $now->format('Y-m-d H:i:s'), $status === 'submitted' ? $now->format('Y-m-d') : null],
                array_map(fn(string $field) => $values[$field], self::FIELDS),
            ));
            $id = (int) $this->db->lastInsertId();
            (new StatusHistory($this->db))->addForProject($id, 'create', null, $status, $now, $holderId);
            $audit->record('create', 'project', $id, null, ['title' => $values['title'], 'status' => $status, 'intention_id' => $intentionId]);
            return $id;
        });
    }

    /**
     * Saves the checked form on a project that is still a draft or in
     * preparation (a submitted project is frozen). Returns false, changing nothing, once it is past that.
     */
    public function update(int $id, array $values, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $values, $audit): bool {
            $stmt = $this->db->prepare('SELECT * FROM `project` WHERE `id` = ? FOR UPDATE');
            $stmt->execute([$id]);
            $current = $stmt->fetch();
            if ($current === false || !in_array($current['status'], ['draft', 'preparation'], true)) {
                return false;
            }

            $old = [];
            $new = [];
            foreach (self::FIELDS as $field) {
                if ((string) $current[$field] !== (string) $values[$field]) {
                    $old[$field] = $current[$field];
                    $new[$field] = $values[$field];
                }
            }
            if ($new === []) {
                return true;
            }
            $stmt = $this->db->prepare('UPDATE `project` SET `' . implode('` = ?, `', array_keys($new)) . '` = ? WHERE `id` = ?');
            $stmt->execute(array_merge(array_values($new), [$id]));
            $audit->record('update', 'project', $id, $old, $new);
            return true;
        });
    }

    /**
     * The projects of an institution that need a nudge, computed on $today
     * (never stored). Archived projects are left out. A project is listed
     * when, for the three rules:
     *  - 'quiet': a draft or in preparation, not updated for more than $quietDays days;
     *  - 'deadline': a draft or in preparation whose call's deadline has passed;
     *  - 'decision': submitted or in evaluation for more than $pendingMonths months.
     * The longest-quiet ones come first.
     *
     * @return array<int, array<string, mixed>> project rows with `holder_name`, `deadline` and `reasons` (a list of the codes above)
     */
    public function needingFollowUp(int $institutionId, DateTimeImmutable $today, int $quietDays, int $pendingMonths): array
    {
        $stmt = $this->db->prepare(
            'SELECT pr.*, a.`full_name` AS `holder_name`, c.`deadline`,
                    (pr.`status` IN (\'draft\', \'preparation\') AND DATE(pr.`updated_at`) < ?) AS `quiet`,
                    (pr.`status` IN (\'draft\', \'preparation\') AND c.`deadline` < ?) AS `deadline_passed`,
                    (pr.`status` IN (\'submitted\', \'evaluation\') AND pr.`submitted_at` < ?) AS `awaiting_decision`
             FROM `project` pr
             JOIN `account` a ON a.`id` = pr.`holder_id`
             LEFT JOIN `call` c ON c.`id` = pr.`call_id`
             WHERE pr.`institution_id` = ? AND pr.`archived_at` IS NULL
             HAVING `quiet` OR `deadline_passed` OR `awaiting_decision`
             ORDER BY pr.`updated_at`, pr.`id`'
        );
        $stmt->execute([
            $today->modify("-$quietDays days")->format('Y-m-d'), $today->format('Y-m-d'),
            $today->modify("-$pendingMonths months")->format('Y-m-d'), $institutionId,
        ]);
        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $row['reasons'] = array_keys(array_filter(['quiet' => $row['quiet'], 'deadline' => $row['deadline_passed'], 'decision' => $row['awaiting_decision']]));
            $rows[] = $this->typed($row);
        }
        return $rows;
    }

    /** Integer columns as integers. */
    private function typed(array $row): array
    {
        foreach (['id', 'intention_id', 'holder_id', 'institution_id', 'project_type_id', 'program_id', 'call_id'] as $key) {
            if (isset($row[$key])) {
                $row[$key] = (int) $row[$key];
            }
        }
        return $row;
    }
}
