<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

/**
 * Base of the analyses (failure causes, help requests, evaluator feedback,
 * partners): they read different tables but share the scope and the filters.
 * The scope is a separate argument from anything the reader chooses, so no
 * choice can widen it.
 */
abstract class AnalysisModel extends Model
{
    /** @param int|null $institutionId the institution the account is limited to, null for the whole country */
    public function __construct(PDO $db, private ?int $institutionId, protected AnalysisFilters $filters)
    {
        parent::__construct($db);
    }

    /**
     * The scope and the filters as a WHERE condition. The arguments are the
     * SQL of the columns that hold each thing; $day is a DATE.
     *
     * @return array{0: string, 1: array<int, int|string>} the condition and its parameters
     */
    protected function conditions(string $institution, string $program, string $day): array
    {
        $where = ['1 = 1'];
        $params = [];
        foreach ([
            ["$institution = ?", $this->institutionId],
            // The filter comes on top of the scope, it never replaces it.
            ["$institution = ?", $this->filters->institutionId],
            ["$institution IN (SELECT `id` FROM `institution` WHERE `region_id` = ?)", $this->filters->regionId],
            ["$program = ?", $this->filters->programId],
            ["$day >= ?", $this->filters->from],
            ["$day <= ?", $this->filters->to],
        ] as [$condition, $value]) {
            if ($value !== null) {
                $where[] = $condition;
                $params[] = $value;
            }
        }
        return [implode(' AND ', $where), $params];
    }
}
