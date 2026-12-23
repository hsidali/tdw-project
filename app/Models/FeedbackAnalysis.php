<?php
declare(strict_types=1);

namespace App\Models;

/** The evaluators' comments and recommendations on every project, by the day they were received. */
final class FeedbackAnalysis extends AnalysisModel
{
    /**
     * The latest received first.
     *
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} rows with
     *         project_title, project_status, institution and program added
     */
    public function feedback(int $page): array
    {
        [$condition, $params] = $this->conditions('pr.`institution_id`', 'pr.`program_id`', 'e.`received_on`');
        return $this->paginate(
            "SELECT e.`id`, e.`project_id`, e.`kind`, e.`body`, e.`received_on`, pr.`title` AS `project_title`, pr.`status` AS `project_status`,
                    COALESCE(NULLIF(i.`acronym`, ''), i.`name`) AS `institution`, COALESCE(NULLIF(p.`acronym`, ''), p.`name`) AS `program`
             FROM `evaluation_feedback` e
             JOIN `project` pr ON pr.`id` = e.`project_id`
             JOIN `institution` i ON i.`id` = pr.`institution_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id` AND p.`deleted_at` IS NULL
             WHERE $condition",
            $params, '`received_on` DESC, `id` DESC', $page,
        );
    }
}
