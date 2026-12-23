<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The rows of the admin's list of accounts. */
final class AccountTable extends Model
{
    /**
     * The accounts that match the filters, by name. The roles the reader may
     * see are a separate argument, so no filter can widen them.
     *
     * @param string[] $roles
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function search(array $roles, AccountFilters $filters, int $page): array
    {
        $where = ['a.`deleted_at` IS NULL', 'a.`role` IN (' . implode(', ', array_fill(0, count($roles), '?')) . ')'];
        $params = $roles;
        foreach (['a.`role`' => $filters->role, 'a.`status`' => $filters->status, 'a.`institution_id`' => $filters->institutionId] as $column => $value) {
            if ($value !== null) {
                $where[] = "$column = ?";
                $params[] = $value;
            }
        }
        if ($filters->q !== '') {
            // The tables compare bytes (utf8mb4_bin): searching must ignore case and accents.
            $columns = ['a.`full_name`', 'a.`username`', 'a.`email`'];
            $where[] = '(' . implode(' OR ', array_map(fn(string $c) => "$c COLLATE utf8mb4_unicode_ci LIKE ?", $columns)) . ')';
            array_push($params, ...array_fill(0, count($columns), '%' . addcslashes($filters->q, '\\%_') . '%'));
        }
        return $this->paginate(
            'SELECT a.`id`, a.`full_name`, a.`username`, a.`email`, a.`role`, a.`status`, a.`last_login_at`,
                    COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`) AS `institution`
             FROM `account` a LEFT JOIN `institution` i ON i.`id` = a.`institution_id`
             WHERE ' . implode(' AND ', $where),
            $params, '`full_name` COLLATE utf8mb4_unicode_ci, `id`', $page,
        );
    }
}
