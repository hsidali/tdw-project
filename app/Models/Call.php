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
     * @return array<int, array{id: int, title: string, year: int, deadline: ?string, description: ?string, program_id: int, program_name: string, program_acronym: string, funder: string, scope_hint: ?string, website: ?string}>
     */
    public function openOn(DateTimeImmutable $today): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.`id`, c.`title`, c.`year`, c.`deadline`, c.`description`,
                    p.`id` AS `program_id`, p.`name` AS `program_name`, p.`acronym` AS `program_acronym`,
                    p.`funder`, p.`scope_hint`, p.`website`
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

    /**
     * Creates a call, national like every call, and records who created it.
     * The inputs are already checked by the controller (see checkedForm).
     *
     * @return int the new call's id
     */
    public function create(int $programId, string $title, int $year, ?string $opensAt, ?string $deadline, int $creatorId, DateTimeImmutable $now, AuditLog $audit): int
    {
        return $this->transaction(function () use ($programId, $title, $year, $opensAt, $deadline, $creatorId, $now, $audit): int {
            $this->db->prepare(
                'INSERT INTO `call` (`program_id`, `title`, `year`, `opens_at`, `deadline`, `created_by`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$programId, $title, $year, $opensAt, $deadline, $creatorId, $now->format('Y-m-d H:i:s')]);
            $id = (int) $this->db->lastInsertId();
            $audit->record('create', 'call', $id, null, ['program_id' => $programId, 'title' => $title, 'year' => $year, 'opens_at' => $opensAt, 'deadline' => $deadline]);
            return $id;
        });
    }

    /**
     * The calls not logically deleted (open or closed), as id => program_id
     * and id => label, for a drop-down list. A holder may link an idea to a
     * call whatever its deadline.
     *
     * @return array<int, array{program_id: int, label: string}> by call id
     */
    public function choices(): array
    {
        $choices = [];
        foreach ($this->db->query(
            'SELECT c.`id`, c.`program_id`, c.`title` FROM `call` c
             JOIN `funding_program` p ON p.`id` = c.`program_id`
             WHERE c.`deleted_at` IS NULL AND p.`deleted_at` IS NULL
             ORDER BY c.`year` DESC, c.`title`'
        ) as $r) {
            $choices[(int) $r['id']] = ['program_id' => (int) $r['program_id'], 'label' => $r['title']];
        }
        return $choices;
    }
}
