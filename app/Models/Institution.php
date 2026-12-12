<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Institutions (table `institution`), as far as sign-up needs them. */
final class Institution extends Model
{
    /**
     * The institutions a new holder may choose, by name: not deleted, active.
     *
     * @return array<int, array{id: int, acronym: string, name: string}>
     */
    public function selectable(): array
    {
        $rows = $this->db->query(
            'SELECT `id`, `acronym`, `name` FROM `institution`
             WHERE `deleted_at` IS NULL AND `is_active` = 1 ORDER BY `acronym`, `name`'
        )->fetchAll();
        return array_map(fn(array $r) => ['id' => (int) $r['id'], 'acronym' => $r['acronym'], 'name' => $r['name']], $rows);
    }

    public function isSelectable(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL AND `is_active` = 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }
}
