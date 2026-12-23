<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Why intentions are abandoned, projects never submitted and projects
 * refused. Everything is counted from one list of cases (CASES), each on the
 * day it happened. With the "primary causes only" filter a case counts once,
 * by its primary cause; otherwise once for each of its causes.
 *
 * A logically deleted cause, program or institution gets no row of its own;
 * the cases behind it still count in cases().
 */
final class FailureAnalysis extends AnalysisModel
{
    /** The situations a failure cause explains. */
    public const CONTEXTS = ['abandonment' => 'Abandon', 'non_submission' => 'Non-soumission', 'refusal' => 'Refus'];

    /**
     * One row per case:
     *   abandonment              an abandoned intention, on the day of the abandonment (archived since or not)
     *   archived_without_reason  an intention archived while still open: nobody said why
     *   non_submission           a project archived in draft or preparation, on the day of the archiving
     *   refusal                  a refused project, on the day of the decision
     */
    private const CASES = '
        SELECT \'abandonment\' AS `context`, `id`, DATE(`abandoned_at`) AS `day`, `institution_id`, `program_id`
            FROM `intention` WHERE `status` = \'abandoned\'
        UNION ALL
        SELECT \'archived_without_reason\', `id`, DATE(`archived_at`), `institution_id`, `program_id`
            FROM `intention` WHERE `status` = \'open\' AND `archived_at` IS NOT NULL
        UNION ALL
        SELECT \'non_submission\', `id`, DATE(`archived_at`), `institution_id`, `program_id`
            FROM `project` WHERE `status` IN (\'draft\', \'preparation\') AND `archived_at` IS NOT NULL
        UNION ALL
        SELECT \'refusal\', `id`, `decision_date`, `institution_id`, `program_id`
            FROM `project` WHERE `status` = \'refused\'';

    /** One row per cause of a case. */
    private const CASE_CAUSES = '
        SELECT \'abandonment\' AS `context`, `intention_id` AS `case_id`, `cause_id`, `is_primary` FROM `intention_failure_cause`
        UNION ALL
        SELECT `context`, `project_id`, `cause_id`, `is_primary` FROM `project_failure_cause`';

    /** @return array<string, int> how many cases of each kind, explained or not */
    public function cases(): array
    {
        [$condition, $params] = $this->caseConditions();
        $stmt = $this->db->prepare('SELECT c.`context`, COUNT(*) FROM (' . self::CASES . ") c WHERE $condition GROUP BY c.`context`");
        $stmt->execute($params);
        $found = $stmt->fetchAll(\PDO::FETCH_KEY_PAIR);
        $cases = [];
        foreach (['abandonment', 'archived_without_reason', 'non_submission', 'refusal'] as $context) {
            $cases[$context] = (int) ($found[$context] ?? 0);
        }
        return $cases;
    }

    /**
     * The causes of each context, the most frequent first.
     *
     * @return array<string, array<int, array{label: string, count: int}>> by context
     */
    public function rankings(): array
    {
        $rankings = array_fill_keys(array_keys(self::CONTEXTS), []);
        foreach ($this->counts('f.`id`', 'f.`label`', '') as $row) {
            $rankings[$row['context']][] = ['label' => $row['label'], 'count' => (int) $row['total']];
        }
        foreach ($rankings as &$ranking) {
            usort($ranking, fn(array $a, array $b) => [$b['count'], $a['label']] <=> [$a['count'], $b['label']]);
        }
        return $rankings;
    }

    /**
     * The causes that comparisons may name, in a fixed order: "Other" last.
     *
     * @return array<int, array{id: int, label: string, is_other: bool}>
     */
    public function causes(): array
    {
        return array_map(
            fn(array $r) => ['id' => (int) $r['id'], 'label' => $r['label'], 'is_other' => (bool) $r['is_other']],
            $this->db->query('SELECT `id`, `label`, `is_other` FROM `failure_cause` WHERE `deleted_at` IS NULL ORDER BY `is_other`, `id`')->fetchAll(),
        );
    }

    /** @return array<string, array<int, array{label: string, total: int, causes: array<int, int>}>> see compare(); work without a program last */
    public function byProgram(): array
    {
        return $this->compare(
            'p.`id`',
            'COALESCE(NULLIF(p.`acronym`, \'\'), p.`name`)',
            'LEFT JOIN `funding_program` p ON p.`id` = c.`program_id`',
            'p.`deleted_at` IS NULL',
        );
    }

    /** @return array<string, array<int, array{label: string, total: int, causes: array<int, int>}>> see compare() */
    public function byInstitution(): array
    {
        return $this->compare(
            'i.`id`',
            'COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`)',
            'JOIN `institution` i ON i.`id` = c.`institution_id`',
            'i.`deleted_at` IS NULL',
        );
    }

    /**
     * How often each cause was named in each group, in one context or in 'all'
     * of them; the group with the most first.
     *
     * @return array<string, array<int, array{label: string, total: int, causes: array<int, int>}>> context => groups, causes by id
     */
    private function compare(string $group, string $label, string $joins, string $condition): array
    {
        $compared = array_fill_keys(['all', ...array_keys(self::CONTEXTS)], []);
        foreach ($this->counts($group, $label, $joins, $condition) as $row) {
            $id = $row['grp'] ?? 0; // no program
            foreach (['all', $row['context']] as $context) {
                $line = &$compared[$context][$id];
                $line ??= ['label' => $row['label'] ?? 'Sans programme', 'total' => 0, 'causes' => []];
                $line['total'] += (int) $row['total'];
                $line['causes'][$row['cause_id']] = ($line['causes'][$row['cause_id']] ?? 0) + (int) $row['total'];
                unset($line);
            }
        }
        foreach ($compared as &$groups) {
            $without = isset($groups[0]) ? [$groups[0]] : [];
            unset($groups[0]);
            usort($groups, fn(array $a, array $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);
            $groups = [...$groups, ...$without];
        }
        return $compared;
    }

    /**
     * Counts the causes by context, group and cause. The arguments are SQL
     * written in this class, never anything from a request.
     *
     * @return array<int, array{grp: ?int, label: ?string, context: string, cause_id: int, total: int}>
     */
    private function counts(string $group, string $label, string $joins, string $condition = '1 = 1'): array
    {
        [$filters, $params] = $this->caseConditions();
        $stmt = $this->db->prepare(
            "SELECT $group AS `grp`, MAX($label) AS `label`, c.`context`, f.`id` AS `cause_id`, COUNT(*) AS `total`
             FROM (" . self::CASES . ') c
             JOIN (' . self::CASE_CAUSES . ") cc ON cc.`context` = c.`context` AND cc.`case_id` = c.`id`
             JOIN `failure_cause` f ON f.`id` = cc.`cause_id` AND f.`deleted_at` IS NULL
             $joins
             WHERE $condition AND $filters" . ($this->filters->primaryOnly ? ' AND cc.`is_primary` = 1' : '') . '
             GROUP BY `grp`, c.`context`, f.`id`'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array{0: string, 1: array<int, int|string>} */
    private function caseConditions(): array
    {
        return $this->conditions('c.`institution_id`', 'c.`program_id`', 'c.`day`');
    }
}
