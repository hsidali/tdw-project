<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** Institutions (table `institution`): the sign-up choices and the validation mode. */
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

    /**
     * The institutions not logically deleted, as id => acronym, to filter the
     * table by. A deactivated one stays: its projects are still there to find.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `acronym`, `name` FROM `institution` WHERE `deleted_at` IS NULL ORDER BY `acronym`, `name`') as $r) {
            $options[(int) $r['id']] = $r['acronym'] !== '' ? $r['acronym'] : $r['name'];
        }
        return $options;
    }

    /** @return array{id: int, acronym: string, name: string, validation_mode: string}|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT `id`, `acronym`, `name`, `validation_mode` FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row === false ? null : ['id' => (int) $row['id']] + $row;
    }

    /**
     * Switches how new holders are validated ('auto' or 'manager') and
     * audit-logs it. Accounts already waiting keep waiting: only the
     * accounts confirmed afterwards follow the new mode. Returns false when
     * the mode was already this one.
     */
    public function setValidationMode(int $id, string $mode, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $mode, $audit): bool {
            $stmt = $this->db->prepare('SELECT `validation_mode` FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL FOR UPDATE');
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn();
            if ($current === false || $current === $mode) {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE `institution` SET `validation_mode` = ? WHERE `id` = ?');
            $stmt->execute([$mode, $id]);
            $audit->record('update', 'institution', $id, ['validation_mode' => $current], ['validation_mode' => $mode]);
            return true;
        });
    }

    public function isSelectable(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL AND `is_active` = 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }
}
