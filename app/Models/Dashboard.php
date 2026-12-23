<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * The statistics of the dashboard, for the whole country or one institution,
 * for one year or all of them.
 *
 * Everything is counted from one list of dated events (EVENTS), so each
 * figure falls in the year its own event happened: an intention in the year
 * it was created, a submission in the year of submission, a decision in the
 * year of the decision. Archived intentions and projects count like the
 * others. A logically deleted program, institution, region, partner or
 * country gets no row of its own; the projects behind it still count in the
 * totals, since projects are never deleted.
 */
final class Dashboard extends Model
{
    /**
     * One row per event: its kind, its day, its institution and its program.
     *   intentions   an intention was created
     *   converted    the same, for those whose project has been submitted since (whenever that was)
     *   projects     a project was recorded
     *   prepared     it reached preparation, or went past it (the first declaration beyond draft)
     *   submitted    it was submitted to its funder
     *   state_X      a project whose state is X today, on the day it was created
     *                (draft, preparation), submitted (submitted, evaluation) or decided
     */
    private const EVENTS = '
        SELECT \'intentions\' AS `kind`, DATE(`created_at`) AS `day`, `institution_id`, `program_id` FROM `intention`
        UNION ALL
        SELECT \'converted\', DATE(n.`created_at`), n.`institution_id`, n.`program_id`
            FROM `intention` n JOIN `project` pr ON pr.`intention_id` = n.`id` WHERE pr.`submitted_at` IS NOT NULL
        UNION ALL
        SELECT \'projects\', DATE(`created_at`), `institution_id`, `program_id` FROM `project`
        UNION ALL
        SELECT \'prepared\', COALESCE((SELECT MIN(h.`event_date`) FROM `status_history` h
                WHERE h.`project_id` = pr.`id` AND h.`to_status` <> \'draft\'), DATE(pr.`created_at`)), pr.`institution_id`, pr.`program_id`
            FROM `project` pr WHERE pr.`status` <> \'draft\'
        UNION ALL
        SELECT \'submitted\', `submitted_at`, `institution_id`, `program_id` FROM `project` WHERE `submitted_at` IS NOT NULL
        UNION ALL
        SELECT CONCAT(\'state_\', `status`),
               CASE WHEN `status` IN (\'draft\', \'preparation\') THEN DATE(`created_at`)
                    WHEN `status` IN (\'submitted\', \'evaluation\') THEN `submitted_at`
                    ELSE `decision_date` END,
               `institution_id`, `program_id` FROM `project`';

    /**
     * @param int|null $institutionId null for the national scope
     * @param int|null $year          null for every year
     */
    public function __construct(\PDO $db, private ?int $institutionId, private ?int $year)
    {
        parent::__construct($db);
    }

    /**
     * The headline figures, the two rates (in percent, null when there is
     * nothing to divide by), the projects by state and the pipeline.
     *
     * @return array<string, mixed>
     */
    public function figures(): array
    {
        $count = $this->counts('0', '', $this->year)[0] ?? [];
        $states = [];
        foreach (array_keys(ProjectFilters::STATES) as $state) {
            $states[$state] = $count["state_$state"] ?? 0;
        }
        return $this->figuresOf($count) + [
            'states' => $states,
            'funnel' => [
                'intention' => $count['intentions'] ?? 0,
                'draft' => $count['projects'] ?? 0,
                'preparation' => $count['prepared'] ?? 0,
                'submitted' => $count['submitted'] ?? 0,
                'decided' => $states['accepted'] + $states['refused'],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> the most submitted first, work without a program last */
    public function byProgram(): array
    {
        $rows = $this->breakdown(
            'p.`id`',
            'COALESCE(NULLIF(p.`acronym`, \'\'), p.`name`, \'\')',
            'LEFT JOIN `funding_program` p ON p.`id` = e.`program_id`',
            'p.`deleted_at` IS NULL',
        );
        $named = array_values(array_filter($rows, fn(array $r) => $r['label'] !== ''));
        $without = array_filter($rows, fn(array $r) => $r['label'] === '');
        return [...$named, ...array_map(fn(array $r) => ['label' => 'Sans programme'] + $r, array_values($without))];
    }

    /** @return array<int, array<string, mixed>> */
    public function byInstitution(): array
    {
        return $this->breakdown(
            'i.`id`',
            'COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`)',
            'JOIN `institution` i ON i.`id` = e.`institution_id`',
            'i.`deleted_at` IS NULL',
        );
    }

    /** @return array<int, array<string, mixed>> */
    public function byRegion(): array
    {
        return $this->breakdown(
            'r.`id`',
            'r.`name`',
            'JOIN `institution` i ON i.`id` = e.`institution_id` JOIN `region` r ON r.`id` = i.`region_id`',
            'r.`deleted_at` IS NULL',
        );
    }

    /**
     * Every year from the first event to $currentYear, quiet ones included,
     * whatever year is selected.
     *
     * @return array<int, array<string, mixed>>
     */
    public function byYear(int $currentYear): array
    {
        $counts = $this->counts('YEAR(e.`day`)', '', null);
        $rows = [];
        for ($year = min([$currentYear, ...array_keys($counts)]); $year <= $currentYear; $year++) {
            $rows[] = ['label' => (string) $year] + $this->figuresOf($counts[$year] ?? []);
        }
        return $rows;
    }

    /**
     * The partners taking part in projects, each counted once per country.
     *
     * @return array<int, array{label: string, partners: int}>
     */
    public function partnersByCountry(): array
    {
        return $this->partners('c.`id`', 'c.`name`', 'JOIN `country` c ON c.`id` = pa.`country_id`', 'c.`deleted_at` IS NULL');
    }

    /**
     * The same, by region of the institution they work with: a partner of two
     * regions counts in both.
     *
     * @return array<int, array{label: string, partners: int}>
     */
    public function partnersByRegion(): array
    {
        return $this->partners(
            'r.`id`',
            'r.`name`',
            'JOIN `institution` i ON i.`id` = pr.`institution_id` JOIN `region` r ON r.`id` = i.`region_id`',
            'r.`deleted_at` IS NULL',
        );
    }

    /** @return array<int, array<string, mixed>> */
    private function breakdown(string $id, string $label, string $joins, string $condition): array
    {
        $rows = [];
        foreach ($this->counts($id, $joins, $this->year, $condition, $label) as $count) {
            $figures = $this->figuresOf($count);
            // An event that no figure counts (a project recorded that year, submitted later) is not worth a row of zeros.
            if (array_filter($figures) !== []) {
                $rows[] = ['label' => $count['label']] + $figures;
            }
        }
        usort($rows, fn(array $a, array $b) => [$b['submitted'], $b['intentions'], $a['label']] <=> [$a['submitted'], $a['intentions'], $b['label']]);
        return $rows;
    }

    /**
     * Counts the events of each kind in each group. $group, $joins, $condition
     * and $label (the name of a group) are SQL written in this class, never anything from a request.
     *
     * @return array<int|string, array<string, int|string>> group => kind => count, and 'label' => its name
     */
    private function counts(string $group, string $joins, ?int $year, string $condition = '1 = 1', string $label = "''"): array
    {
        $params = [];
        if ($this->institutionId !== null) {
            $condition .= ' AND e.`institution_id` = ?';
            $params[] = $this->institutionId;
        }
        if ($year !== null) {
            $condition .= ' AND YEAR(e.`day`) = ?';
            $params[] = $year;
        }
        $stmt = $this->db->prepare(
            "SELECT $group AS `grp`, MAX($label) AS `label`, e.`kind`, COUNT(*) AS `total` FROM (" . self::EVENTS . ") e $joins WHERE $condition GROUP BY `grp`, e.`kind`"
        );
        $stmt->execute($params);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $group = $row['grp'] ?? 0; // no program
            $counts[$group]['label'] = $row['label'];
            $counts[$group][$row['kind']] = (int) $row['total'];
        }
        return $counts;
    }

    /**
     * @param array<string, int|string> $count one group of counts()
     * @return array<string, int|float|null>
     */
    private function figuresOf(array $count): array
    {
        $rate = fn(int $part, int $whole): ?float => $whole === 0 ? null : round(100 * $part / $whole, 1);
        $intentions = $count['intentions'] ?? 0;
        $accepted = $count['state_accepted'] ?? 0;
        $refused = $count['state_refused'] ?? 0;
        return [
            'intentions' => $intentions,
            'drafts' => ($count['state_draft'] ?? 0) + ($count['state_preparation'] ?? 0),
            'submitted' => $count['submitted'] ?? 0,
            'accepted' => $accepted,
            'refused' => $refused,
            'pending' => ($count['state_submitted'] ?? 0) + ($count['state_evaluation'] ?? 0),
            'conversion_rate' => $rate($count['converted'] ?? 0, $intentions),
            'acceptance_rate' => $rate($accepted, $accepted + $refused),
        ];
    }

    /**
     * A partnership has no date of its own: it counts in the year its project was created.
     *
     * @return array<int, array{label: string, partners: int}>
     */
    private function partners(string $id, string $label, string $joins, string $condition): array
    {
        $params = [];
        if ($this->institutionId !== null) {
            $condition .= ' AND pr.`institution_id` = ?';
            $params[] = $this->institutionId;
        }
        if ($this->year !== null) {
            $condition .= ' AND YEAR(pr.`created_at`) = ?';
            $params[] = $this->year;
        }
        $stmt = $this->db->prepare(
            "SELECT MAX($label) AS `label`, COUNT(DISTINCT pa.`id`) AS `partners`
             FROM `project_partner` pp
             JOIN `project` pr ON pr.`id` = pp.`project_id`
             JOIN `partner` pa ON pa.`id` = pp.`partner_id`
             $joins
             WHERE pa.`deleted_at` IS NULL AND $condition
             GROUP BY $id ORDER BY `partners` DESC, `label`"
        );
        $stmt->execute($params);
        return array_map(fn(array $r) => ['label' => $r['label'], 'partners' => (int) $r['partners']], $stmt->fetchAll());
    }
}
