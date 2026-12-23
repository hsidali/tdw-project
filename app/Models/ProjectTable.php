<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * The rows of the table of projects. Each project falls in one group on the
 * day the table is read:
 *   0  its call is open (deadline that day or later, or none);
 *   1  current year: its call closed this year, or, without a call, one of
 *      its events (creation, declaration, submission, decision) is this year;
 *   2  previous years, shown only on request.
 */
final class ProjectTable extends Model
{
    private const PER_PAGE = 10;

    /** The column behind each choice of ProjectFilters::DATES. */
    private const DATE_COLUMNS = ['created' => 'DATE(pr.`created_at`)', 'submitted' => 'pr.`submitted_at`', 'decided' => 'pr.`decision_date`'];

    /** The latest day something was declared about a project. Archiving is not a declaration. */
    private const LAST_EVENT = 'GREATEST(
        DATE(pr.`created_at`), COALESCE(pr.`submitted_at`, pr.`created_at`), COALESCE(pr.`decision_date`, pr.`created_at`),
        COALESCE((SELECT MAX(h.`event_date`) FROM `status_history` h
                  WHERE h.`project_id` = pr.`id` AND h.`action` IN (\'create\', \'transition\', \'cancel_declaration\', \'correction\')), pr.`created_at`))';

    /**
     * The projects of the whole country, or of one institution, that match
     * the filters. The scope is a separate argument from anything the reader
     * chooses, so no choice can widen it.
     *
     * Open calls come first, nearest deadline first; then the latest activity first.
     *
     * @param int|null $institutionId null for the national scope
     * @param int      $page          from 1; a page past either end gives the nearest one
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function search(?int $institutionId, ProjectFilters $filters, DateTimeImmutable $today, int $page): array
    {
        [$where, $params] = $this->conditions($institutionId, $filters);
        // The group decides what is hidden, so the count runs on the same query as the rows.
        $query = 'SELECT pr.`id`, pr.`title`, pr.`scope`, pr.`status`, pr.`submitted_at`, pr.`decision_date`, pr.`archived_at`,
                    a.`full_name` AS `holder_name`, i.`acronym` AS `institution`, t.`label` AS `type_label`,
                    p.`acronym` AS `program`, c.`title` AS `call_title`,
                    CASE
                        WHEN c.`id` IS NOT NULL AND (c.`deadline` IS NULL OR c.`deadline` >= ?) THEN 0
                        WHEN c.`id` IS NOT NULL THEN IF(c.`deadline` >= ?, 1, 2)
                        ELSE IF(' . self::LAST_EVENT . ' >= ?, 1, 2)
                    END AS `age_group`,
                    c.`deadline`, ' . self::LAST_EVENT . ' AS `last_event`
             ' . $this->from() . $where . ($filters->previousYears ? '' : '
             HAVING `age_group` < 2');
        $newYear = $today->format('Y') . '-01-01';
        $params = array_merge([$today->format('Y-m-d'), $newYear, $newYear], $params);

        $count = $this->db->prepare('SELECT COUNT(*) FROM (' . $query . ') AS `matching`');
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = max(1, min($page, $pages));

        $stmt = $this->db->prepare($query . '
             ORDER BY `age_group`,
                      IF(`age_group` = 0, `deadline` IS NULL, 0), IF(`age_group` = 0, `deadline`, NULL),
                      `last_event` DESC, `id` DESC
             LIMIT ' . self::PER_PAGE . ' OFFSET ' . ($page - 1) * self::PER_PAGE);
        $stmt->execute($params);
        return ['rows' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    private function from(): string
    {
        return 'FROM `project` pr
             JOIN `account` a ON a.`id` = pr.`holder_id`
             JOIN `institution` i ON i.`id` = pr.`institution_id`
             JOIN `project_type` t ON t.`id` = pr.`project_type_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id`
             LEFT JOIN `call` c ON c.`id` = pr.`call_id`';
    }

    /** @return array{0: string, 1: array<int, mixed>} the WHERE clause and its parameters */
    private function conditions(?int $institutionId, ProjectFilters $filters): array
    {
        $where = [];
        $params = [];
        $add = function (string $condition, mixed ...$values) use (&$where, &$params): void {
            $where[] = $condition;
            array_push($params, ...$values);
        };

        if (!$filters->archived) {
            $add('pr.`archived_at` IS NULL');
        }
        if ($institutionId !== null) {
            $add('pr.`institution_id` = ?', $institutionId);
        }
        foreach ([
            'pr.`project_type_id`' => $filters->typeId,
            'pr.`program_id`' => $filters->programId,
            'pr.`institution_id`' => $filters->institutionId,
            'i.`region_id`' => $filters->regionId,
            'pr.`scope`' => $filters->scope,
        ] as $column => $value) {
            if ($value !== null) {
                $add("$column = ?", $value);
            }
        }
        // A decision is the state of a decided project, so both filters look at the same column.
        foreach ([$filters->state, $filters->decision] as $status) {
            if ($status !== null) {
                $add('pr.`status` = ?', $status);
            }
        }
        $column = self::DATE_COLUMNS[$filters->date];
        if ($filters->from !== null) {
            $add("$column >= ?", $filters->from);
        }
        if ($filters->to !== null) {
            $add("$column <= ?", $filters->to);
        }
        if ($filters->q !== '') {
            // The tables compare bytes (utf8mb4_bin): searching must ignore case and accents.
            $like = '%' . addcslashes($filters->q, '\\%_') . '%';
            $columns = ['pr.`title`', 'a.`full_name`', 'i.`name`', 'i.`acronym`', 'p.`name`', 'p.`acronym`'];
            $add(
                '(' . implode(' OR ', array_map(fn(string $c) => "$c COLLATE utf8mb4_unicode_ci LIKE ?", $columns)) . ')',
                ...array_fill(0, count($columns), $like),
            );
        }
        return [$where === [] ? '' : ' WHERE ' . implode(' AND ', $where), $params];
    }
}
