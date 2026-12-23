<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** What still uses a record: the reason a logical deletion is refused. */
final class Usages extends Model
{
    /**
     * The usages by active work: projects not archived, and intentions not
     * archived either and not converted (their project counts instead).
     *
     * @param string $project   SQL condition on `project` with one parameter, the record's id
     * @param string $intention the same on `intention`
     * @return array<int, array{0: string, 1: string, 2: string}> see describe()
     */
    public static function activeWork(string $project, string $intention): array
    {
        return [
            ["SELECT COUNT(*) FROM `project` WHERE $project AND `archived_at` IS NULL", 'projet actif', 'projets actifs'],
            ["SELECT COUNT(*) FROM `intention` WHERE $intention AND `archived_at` IS NULL AND `status` <> 'converted'", 'intention active', 'intentions actives'],
        ];
    }

    /**
     * « 2 projets actifs, 1 intention active », or null when nothing uses the record.
     *
     * @param array<int, array{0: string, 1: string, 2: string}> $usages each a count (one parameter, the record's id) and the name of what it counts, one and several
     */
    public function describe(array $usages, int $id): ?string
    {
        $users = [];
        foreach ($usages as [$sql, $one, $several]) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $count = (int) $stmt->fetchColumn();
            if ($count > 0) {
                $users[] = $count . ' ' . ($count > 1 ? $several : $one);
            }
        }
        return $users === [] ? null : implode(', ', $users);
    }
}
