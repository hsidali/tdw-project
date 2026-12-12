<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Calls of the funding programs (table `call`, a reserved word: always in
 * backticks). Whether a call is open is computed from its deadline and
 * today's date, never stored.
 */
final class Call extends Model
{
    /**
     * The open calls on $today: deadline that day or later, or no deadline.
     * Nearest deadline first, calls without a deadline last. Logically
     * deleted calls, and calls of a logically deleted program, are left out.
     *
     * @return array<int, array{id: int, title: string, year: int, deadline: ?string, program_name: string, program_acronym: string}>
     */
    public function openOn(DateTimeImmutable $today): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.`id`, c.`title`, c.`year`, c.`deadline`,
                    p.`name` AS `program_name`, p.`acronym` AS `program_acronym`
             FROM `call` c
             JOIN `funding_program` p ON p.`id` = c.`program_id`
             WHERE c.`deleted_at` IS NULL
               AND p.`deleted_at` IS NULL
               AND (c.`deadline` IS NULL OR c.`deadline` >= ?)
             ORDER BY c.`deadline` IS NULL, c.`deadline`, c.`title`'
        );
        $stmt->execute([$today->format('Y-m-d')]);
        return $stmt->fetchAll();
    }
}
