<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * The logically deleted records of every table that has some, for the
 * superadmin: what was deleted, by whom and when, and how to put it back.
 *
 * A record comes back only where it can live: not under a deleted parent (a
 * call of a deleted program), and not as a second manager of an institution.
 * The table names and the SQL come from the list below, never from a request.
 */
final class Trash extends Model
{
    /**
     * table => title:  the heading of its list
     *          name:   SQL that names a record (the row is `r`)
     *          detail: SQL that tells it from the others
     *          needs:  the columns that lead to its parents: the parent's table, and how to call it
     *          note:   what to know before restoring one
     */
    private const TABLES = [
        'account' => [
            'title' => 'Comptes', 'name' => 'r.`full_name`', 'detail' => 'CONCAT(r.`username`, \' · \', r.`email`)',
            'needs' => ['institution_id' => ['institution', 'son établissement']],
            'note' => 'Si le compte était actif, cette personne pourra de nouveau se connecter.',
        ],
        'partner' => [
            'title' => 'Partenaires', 'name' => 'r.`name`',
            'detail' => 'CONCAT(r.`city`, \', \', (SELECT c.`name` FROM `country` c WHERE c.`id` = r.`country_id`),
                COALESCE((SELECT CONCAT(\' · fusionné dans \', k.`name`) FROM `partner` k WHERE k.`id` = r.`merged_into_id`), \'\'))',
            'needs' => ['country_id' => ['country', 'son pays']],
            'note' => self::MERGED,
        ],
        'project_document' => [
            'title' => 'Documents', 'name' => 'r.`original_name`', 'detail' => '(SELECT pr.`title` FROM `project` pr WHERE pr.`id` = r.`project_id`)',
        ],
        Institution::TABLE => [
            'title' => Institution::TITLE, 'name' => 'r.`name`', 'detail' => 'r.`acronym`',
            'needs' => ['region_id' => ['region', 'sa région'], 'wilaya_id' => ['wilaya', 'sa wilaya']],
        ],
        Region::TABLE => ['title' => Region::TITLE, 'name' => 'r.`name`', 'detail' => 'r.`code`'],
        Wilaya::TABLE => ['title' => Wilaya::TITLE, 'name' => 'r.`name`', 'detail' => 'r.`code`'],
        Country::TABLE => ['title' => Country::TITLE, 'name' => 'r.`name`', 'detail' => 'r.`iso2`'],
        FundingProgram::TABLE => ['title' => FundingProgram::TITLE, 'name' => 'r.`name`', 'detail' => 'r.`acronym`'],
        Call::TABLE => [
            'title' => Call::TITLE, 'name' => 'r.`title`',
            'detail' => 'CONCAT((SELECT p.`name` FROM `funding_program` p WHERE p.`id` = r.`program_id`), \' · \', r.`year`)',
            'needs' => ['program_id' => ['funding_program', 'son programme']],
            'note' => self::MERGED,
        ],
        ProjectType::TABLE => ['title' => ProjectType::TITLE, 'name' => 'r.`label`', 'detail' => 'r.`description`'],
        FailureCause::TABLE => ['title' => FailureCause::TITLE, 'name' => 'r.`label`', 'detail' => 'r.`description`'],
    ];

    private const MERGED = 'Si c\'était un doublon fusionné, ses projets restent avec l\'élément gardé.';

    /** @return array<string, string> table => the heading of its list */
    public static function titles(): array
    {
        return array_map(fn(array $t) => $t['title'], self::TABLES);
    }

    /** What to know before restoring a record of this table, '' for nothing. */
    public static function note(string $table): string
    {
        return self::TABLES[$table]['note'] ?? '';
    }

    /** @return array<string, int> table => how many deleted records it has */
    public function counts(): array
    {
        $counts = [];
        foreach (array_keys(self::TABLES) as $table) {
            $counts[$table] = (int) $this->db->query("SELECT COUNT(*) FROM `$table` WHERE `deleted_at` IS NOT NULL")->fetchColumn();
        }
        return $counts;
    }

    /**
     * The deleted records of a table, the latest deletion first.
     *
     * @return array{rows: array<int, array{id: int, name: string, detail: string, deleted_at: string, deleted_by: ?string}>, total: int, page: int, pages: int}
     */
    public function list(string $table, int $page): array
    {
        return $this->paginate($this->select($table) . ' WHERE r.`deleted_at` IS NOT NULL', [], '`deleted_at` DESC, `id` DESC', $page);
    }

    /** @return array{id: int, name: string, detail: string, deleted_at: string, deleted_by: ?string}|null a deleted record of a known table */
    public function find(string $table, int $id): ?array
    {
        if (!isset(self::TABLES[$table])) {
            return null;
        }
        $stmt = $this->db->prepare($this->select($table) . ' WHERE r.`deleted_at` IS NOT NULL AND r.`id` = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Puts a record back, as it was when it was deleted. A partner merged into
     * another one is its own partner again; its projects stay with the other.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function restore(string $table, int $id, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($table, $id, $audit): ?string {
            $stmt = $this->db->prepare("SELECT * FROM `$table` WHERE `id` = ? AND `deleted_at` IS NOT NULL FOR UPDATE");
            $stmt->execute([$id]);
            $record = $stmt->fetch();
            if ($record === false) {
                return 'Cet élément n\'est plus dans la corbeille.';
            }
            // Locked too: nobody deletes a parent, or gives an institution a manager, in the meantime.
            foreach (self::TABLES[$table]['needs'] ?? [] as $column => [$parent, $what]) {
                $stmt = $this->db->prepare("SELECT `name`, `deleted_at` FROM `$parent` WHERE `id` = ? FOR UPDATE");
                $stmt->execute([$record[$column]]);
                $found = $stmt->fetch();
                if ($found !== false && $found['deleted_at'] !== null) {
                    return "Restaurez d'abord $what : {$found['name']}.";
                }
            }
            $manager = $table === 'account' ? $this->managerInPlaceOf($id) : null;
            if ($manager !== null) {
                return "Son établissement a maintenant un autre gestionnaire : $manager. Supprimez d'abord ce compte-là, ou affectez-le à un autre établissement.";
            }

            $cleared = array_filter(array_intersect_key($record, ['deleted_at' => 1, 'deleted_by' => 1, 'merged_into_id' => 1]), fn($value) => $value !== null);
            $this->db->prepare("UPDATE `$table` SET " . implode(', ', array_map(fn(string $c) => "`$c` = NULL", array_keys($cleared))) . ' WHERE `id` = ?')->execute([$id]);
            $audit->record('restore', $table, $id, $cleared, array_fill_keys(array_keys($cleared), null));
            return null;
        });
    }

    private function select(string $table): string
    {
        ['name' => $name, 'detail' => $detail] = self::TABLES[$table];
        return "SELECT r.`id`, $name AS `name`, $detail AS `detail`, r.`deleted_at`, a.`full_name` AS `deleted_by`
                FROM `$table` r LEFT JOIN `account` a ON a.`id` = r.`deleted_by`";
    }

    /** Who now runs the institution of a deleted manager; null when the place is free, or for an account that is not a manager's. */
    private function managerInPlaceOf(int $accountId): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT m.`full_name` FROM `account` d JOIN `account` m ON m.`managed_institution_id` = d.`institution_id`
             WHERE d.`id` = ? AND d.`role` = \'manager\''
        );
        $stmt->execute([$accountId]);
        return $stmt->fetchColumn() ?: null;
    }
}
