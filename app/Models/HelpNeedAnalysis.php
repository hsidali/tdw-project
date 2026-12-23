<?php
declare(strict_types=1);

namespace App\Models;

/**
 * The help needs holders have expressed, counted and listed, read-only
 * (HelpRequest does the writing). A request counts on the day it was made,
 * for the program of the intention or project it is about.
 */
final class HelpNeedAnalysis extends AnalysisModel
{
    private const FROM = '
        FROM `help_request` h
        LEFT JOIN `account` a ON a.`id` = h.`holder_id` AND a.`deleted_at` IS NULL
        JOIN `institution` i ON i.`id` = h.`institution_id`
        LEFT JOIN `intention` n ON n.`id` = h.`intention_id`
        LEFT JOIN `project` pr ON pr.`id` = h.`project_id`';

    /**
     * How many requests of each need, by status; the most asked first, the
     * needs nobody expressed left out.
     *
     * @return array<int, array{label: string, open: int, contacted: int, closed: int, total: int}>
     */
    public function needs(): array
    {
        [$condition, $params] = $this->requestConditions();
        $stmt = $this->db->prepare('SELECT h.`help_need`, h.`status`, COUNT(*) AS `total` ' . self::FROM . " WHERE $condition GROUP BY h.`help_need`, h.`status`");
        $stmt->execute($params);
        $needs = [];
        foreach ($stmt->fetchAll() as $row) {
            $needs[$row['help_need']] ??= ['label' => HelpRequest::NEEDS[$row['help_need']], 'open' => 0, 'contacted' => 0, 'closed' => 0, 'total' => 0];
            $needs[$row['help_need']][$row['status']] = (int) $row['total'];
            $needs[$row['help_need']]['total'] += (int) $row['total'];
        }
        usort($needs, fn(array $a, array $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);
        return $needs;
    }

    /**
     * The requests themselves, newest first.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} rows with
     *         holder_name, institution and parent_title added
     */
    public function requests(int $page): array
    {
        [$condition, $params] = $this->requestConditions();
        return $this->paginate(
            'SELECT h.*, a.`full_name` AS `holder_name`, COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`) AS `institution`,
                    COALESCE(n.`title`, pr.`title`) AS `parent_title` ' . self::FROM . " WHERE $condition",
            $params, '`created_at` DESC, `id` DESC', $page,
        );
    }

    /** @return array{0: string, 1: array<int, int|string>} */
    private function requestConditions(): array
    {
        return $this->conditions('h.`institution_id`', 'COALESCE(n.`program_id`, pr.`program_id`)', 'DATE(h.`created_at`)');
    }
}
