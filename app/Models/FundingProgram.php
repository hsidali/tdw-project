<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Funding programs (table `funding_program`), as far as the public pages show them. */
final class FundingProgram extends Model
{
    /**
     * The programs not logically deleted, by acronym.
     *
     * @return array<int, array{id: int, name: string, acronym: string, description: ?string, funder: string, scope_hint: ?string, website: ?string}>
     */
    public function listActive(): array
    {
        $rows = $this->db->query(
            'SELECT `id`, `name`, `acronym`, `description`, `funder`, `scope_hint`, `website`
             FROM `funding_program` WHERE `deleted_at` IS NULL ORDER BY `acronym`, `name`'
        )->fetchAll();
        return array_map(fn(array $r) => ['id' => (int) $r['id']] + $r, $rows);
    }

    /** 'none' or 'estimate' for a program not logically deleted; null for any other id. */
    public function budgetMode(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT `budget_mode` FROM `funding_program` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        $mode = $stmt->fetchColumn();
        return $mode === false ? null : $mode;
    }

    /**
     * The programs not logically deleted, as id => acronym (or name) for a drop-down list.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->listActive() as $p) {
            $options[$p['id']] = $p['acronym'] !== '' ? $p['acronym'] : $p['name'];
        }
        return $options;
    }
}
