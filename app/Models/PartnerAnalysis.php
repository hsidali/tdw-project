<?php
declare(strict_types=1);

namespace App\Models;

/**
 * The collaborations: one row per partner taking part in a project, so a
 * project with two partners is two collaborations. A collaboration has no
 * date, so it counts in the period its project was created in. Archived
 * projects count; a logically deleted partner does not, and a logically
 * deleted country has no row of its own.
 */
final class PartnerAnalysis extends AnalysisModel
{
    /** Which partners and projects collaborate; the map of collaborations reads the same ones. */
    public const FROM = '
        FROM `project_partner` pp
        JOIN `project` pr ON pr.`id` = pp.`project_id`
        JOIN `partner` pa ON pa.`id` = pp.`partner_id` AND pa.`deleted_at` IS NULL
        JOIN `country` c ON c.`id` = pa.`country_id`';

    /** All, submitted, accepted: each one is part of the one before. SUM() of no row is NULL. */
    private const COUNTS = '
        COUNT(*) AS `total`,
        COALESCE(SUM(pr.`submitted_at` IS NOT NULL), 0) AS `submitted`,
        COALESCE(SUM(pr.`status` = \'accepted\'), 0) AS `accepted`';

    /** @return array{partners: int, total: int, submitted: int, accepted: int} the partners, each once, and their collaborations */
    public function figures(): array
    {
        [$condition, $params] = $this->collaborationConditions();
        $stmt = $this->db->prepare('SELECT COUNT(DISTINCT pa.`id`) AS `partners`, ' . self::COUNTS . self::FROM . " WHERE $condition");
        $stmt->execute($params);
        return array_map('intval', $stmt->fetch());
    }

    /** @return array<int, array{label: string, total: int, submitted: int, accepted: int}> the most collaborations first */
    public function byCountry(): array
    {
        return $this->countedBy('c.`id`', 'c.`name`', 'c.`deleted_at` IS NULL');
    }

    /** @return array<int, array{label: string, total: int, submitted: int, accepted: int}> the most collaborations first */
    public function byContinent(): array
    {
        return array_map(
            fn(array $row) => ['label' => Country::CONTINENTS[$row['label']]] + $row,
            $this->countedBy('c.`continent`', 'c.`continent`'),
        );
    }

    /**
     * The partners by number of shared projects; between equals, the one with
     * more submitted, then accepted projects comes first.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} rows with
     *         id, name, country, total, submitted, accepted and institutions (how many)
     */
    public function ranking(int $page): array
    {
        [$condition, $params] = $this->collaborationConditions();
        return $this->paginate(
            'SELECT pa.`id`, pa.`name`, c.`name` AS `country`, COUNT(DISTINCT pr.`institution_id`) AS `institutions`, '
                . self::COUNTS . self::FROM . " WHERE $condition GROUP BY pa.`id`, pa.`name`, c.`name`",
            $params, '`total` DESC, `submitted` DESC, `accepted` DESC, `name`, `id`', $page,
        );
    }

    /**
     * The projects of one partner, the latest created first.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} rows with institution, program and the partner's role
     */
    public function projectsOf(int $partnerId, int $page): array
    {
        [$condition, $params] = $this->collaborationConditions();
        return $this->paginate(
            'SELECT pr.`id`, pr.`title`, pr.`status`, pr.`submitted_at`, pr.`archived_at`, pr.`created_at`, pp.`role`,
                    COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`) AS `institution`, COALESCE(NULLIF(p.`acronym`, \'\'), p.`name`) AS `program`'
                . self::FROM . '
             JOIN `institution` i ON i.`id` = pr.`institution_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id` AND p.`deleted_at` IS NULL' . "
             WHERE $condition AND pa.`id` = ?",
            [...$params, $partnerId], '`created_at` DESC, `id` DESC', $page,
        );
    }

    /**
     * The institutions one partner works with, the most shared projects first.
     *
     * @return array<int, array{label: string, total: int, submitted: int, accepted: int}>
     */
    public function institutionsOf(int $partnerId): array
    {
        return $this->countedBy(
            'i.`id`',
            'IF(i.`acronym` = \'\', i.`name`, CONCAT(i.`name`, \' (\', i.`acronym`, \')\'))',
            'i.`deleted_at` IS NULL AND pa.`id` = ?',
            [$partnerId],
            ' JOIN `institution` i ON i.`id` = pr.`institution_id`',
        );
    }

    /**
     * The collaborations of each group. $group, $label, $extra and $join are
     * SQL written in this class, never anything from a request.
     *
     * @param array<int, int> $extraParams the parameters of $extra
     * @return array<int, array{label: string, total: int, submitted: int, accepted: int}>
     */
    private function countedBy(string $group, string $label, string $extra = '1 = 1', array $extraParams = [], string $join = ''): array
    {
        [$condition, $params] = $this->collaborationConditions();
        $stmt = $this->db->prepare(
            "SELECT MAX($label) AS `label`, " . self::COUNTS . self::FROM . $join
            . " WHERE $condition AND $extra GROUP BY $group ORDER BY `total` DESC, `submitted` DESC, `accepted` DESC, `label`"
        );
        $stmt->execute([...$params, ...$extraParams]);
        return array_map(fn(array $r) => [
            'label' => $r['label'], 'total' => (int) $r['total'], 'submitted' => (int) $r['submitted'], 'accepted' => (int) $r['accepted'],
        ], $stmt->fetchAll());
    }

    /** @return array{0: string, 1: array<int, int|string>} the shared conditions, and the country of the partner */
    private function collaborationConditions(): array
    {
        [$condition, $params] = $this->conditions('pr.`institution_id`', 'pr.`program_id`', 'DATE(pr.`created_at`)');
        if ($this->filters->countryId !== null) {
            $condition .= ' AND pa.`country_id` = ?';
            $params[] = $this->filters->countryId;
        }
        return [$condition, $params];
    }
}
