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
}
