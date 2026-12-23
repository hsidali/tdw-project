<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Text;
use DateTimeImmutable;

/**
 * Partner organisations (table `partner`). Two partners are the same when
 * their normalised names are equal in the same country: normalise() is used
 * by the duplicate check and by the search, so they always agree.
 */
final class Partner extends Model implements Mergeable
{
    public const TYPES = [
        'university' => 'Université', 'research_center' => 'Centre de recherche', 'company' => 'Entreprise',
        'public_body' => 'Organisme public', 'other' => 'Autre',
    ];

    /** Words that say nothing about which organisation it is. */
    private const FILLERS = [
        'university', 'universite', 'universitat', 'universidad', 'universidade', 'universita',
        'of', 'de', 'du', 'des', 'la', 'le', 'les', 'the', 'and', 'et', 'd', 'l', 'di', 'da', 'do', 'del', 'von', 'der',
    ];

    /** "Université de Lund" and "Lund University" both give "lund". */
    public static function normalise(string $name): string
    {
        return implode(' ', array_diff(Text::words($name), self::FILLERS));
    }

    /** @return array<string, mixed>|null a partner that is not logically deleted */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `partner` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string, mixed>|null the same, with the name of its country and its continent */
    public function details(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.`name` AS `country`, c.`continent`
             FROM `partner` p JOIN `country` c ON c.`id` = p.`country_id`
             WHERE p.`id` = ? AND p.`deleted_at` IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Up to 10 partners whose name matches what is typed, in a country when one is given.
     *
     * @return array<int, array{id: int, name: string, city: string, country: string}>
     */
    public function search(string $typed, ?int $countryId): array
    {
        $needle = self::normalise($typed);
        if ($needle === '') {
            return [];
        }
        $stmt = $this->db->prepare(
            'SELECT p.`id`, p.`name`, p.`city`, c.`name` AS `country`
             FROM `partner` p JOIN `country` c ON c.`id` = p.`country_id`
             WHERE p.`deleted_at` IS NULL AND p.`normalized_name` LIKE ?' . ($countryId === null ? '' : ' AND p.`country_id` = ?') . '
             ORDER BY p.`name` LIMIT 10'
        );
        $stmt->execute($countryId === null ? ['%' . $needle . '%'] : ['%' . $needle . '%', $countryId]);
        return array_map(fn(array $r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'city' => $r['city'], 'country' => $r['country']], $stmt->fetchAll());
    }

    public function mergeChoices(): array
    {
        $choices = [];
        foreach ($this->db->query(
            'SELECT p.`id`, p.`name`, p.`city`, c.`name` AS `country`,
                    (SELECT COUNT(*) FROM `project_partner` pp WHERE pp.`partner_id` = p.`id`) AS `projects`
             FROM `partner` p JOIN `country` c ON c.`id` = p.`country_id`
             WHERE p.`deleted_at` IS NULL
             ORDER BY c.`name` COLLATE utf8mb4_unicode_ci, p.`name` COLLATE utf8mb4_unicode_ci, p.`id`'
        ) as $r) {
            $choices[$r['id']] = "{$r['country']} · {$r['name']} ({$r['city']}) · {$r['projects']} projet" . ($r['projects'] > 1 ? 's' : '');
        }
        return $choices;
    }

    /**
     * Gives the partner kept every project of the duplicate, whatever its
     * state, then deletes the duplicate logically. A project linked to both
     * keeps one link, as coordinator if either was.
     */
    public function merge(int $keepId, int $duplicateId, int $accountId, DateTimeImmutable $now, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($keepId, $duplicateId, $accountId, $now, $audit): ?string {
            $stmt = $this->db->prepare(
                'SELECT `id`, `name`, `country_id`, `city`, `type`, `website` FROM `partner` WHERE `id` IN (?, ?) AND `deleted_at` IS NULL ORDER BY `id` FOR UPDATE'
            );
            $stmt->execute([$keepId, $duplicateId]);
            $partners = array_column($stmt->fetchAll(), null, 'id');
            if (count($partners) !== 2) {
                return 'Choisissez deux partenaires différents.';
            }

            $stmt = $this->db->prepare(
                'SELECT d.`project_id`, d.`role`, k.`role` AS `kept_role` FROM `project_partner` d
                 LEFT JOIN `project_partner` k ON k.`project_id` = d.`project_id` AND k.`partner_id` = ?
                 WHERE d.`partner_id` = ? ORDER BY d.`project_id` FOR UPDATE'
            );
            $stmt->execute([$keepId, $duplicateId]);
            $links = $stmt->fetchAll();
            foreach ($links as $link) {
                $this->moveLink($link, $keepId, $duplicateId, $audit);
            }

            // The partners merged into the duplicate earlier now lead to the one kept too.
            $this->db->prepare('UPDATE `partner` SET `merged_into_id` = ? WHERE `merged_into_id` = ?')->execute([$keepId, $duplicateId]);
            $this->db->prepare('UPDATE `partner` SET `deleted_at` = ?, `deleted_by` = ?, `merged_into_id` = ? WHERE `id` = ?')
                ->execute([$now->format('Y-m-d H:i:s'), $accountId, $keepId, $duplicateId]);
            $audit->record('soft_delete', 'partner', $duplicateId, array_diff_key($partners[$duplicateId], ['id' => 0]), null);
            $audit->record('merge', 'partner', $keepId, null, ['duplicate_id' => $duplicateId, 'projects' => count($links)]);
            return null;
        });
    }

    /** @param array{project_id: int, role: string, kept_role: ?string} $link a project of the duplicate, and the role the partner kept already has in it */
    private function moveLink(array $link, int $keepId, int $duplicateId, AuditLog $audit): void
    {
        $project = $link['project_id'];
        if ($link['kept_role'] === null) {
            $this->db->prepare('UPDATE `project_partner` SET `partner_id` = ? WHERE `project_id` = ? AND `partner_id` = ?')->execute([$keepId, $project, $duplicateId]);
            $audit->record('update', 'project_partner', $project, ['partner_id' => $duplicateId], ['partner_id' => $keepId]);
            return;
        }
        $this->db->prepare('DELETE FROM `project_partner` WHERE `project_id` = ? AND `partner_id` = ?')->execute([$project, $duplicateId]);
        $audit->record('delete', 'project_partner', $project, ['partner_id' => $duplicateId, 'role' => $link['role']], null);
        if ($link['role'] === 'coordinator' && $link['kept_role'] !== 'coordinator') {
            $this->db->prepare('UPDATE `project_partner` SET `role` = \'coordinator\' WHERE `project_id` = ? AND `partner_id` = ?')->execute([$project, $keepId]);
            $audit->record('update', 'project_partner', $project, ['partner_id' => $keepId, 'role' => $link['kept_role']], ['partner_id' => $keepId, 'role' => 'coordinator']);
        }
    }

    /**
     * The partner (even a logically deleted one: the unique key covers it) with
     * this normalised name in this country, if any. For a merged duplicate, the
     * partner it was merged into.
     */
    public function duplicateOf(string $name, int $countryId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.* FROM `partner` n JOIN `partner` p ON p.`id` = COALESCE(n.`merged_into_id`, n.`id`)
             WHERE n.`normalized_name` = ? AND n.`country_id` = ?'
        );
        $stmt->execute([self::normalise($name), $countryId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Creates a partner from checked values (name, country_id, city, type, website).
     *
     * @return array{id: int}|array{existing: array<string, mixed>} the new id, or the partner that already exists (nothing created); a deleted one has deleted_at set
     */
    public function create(array $values, int $accountId, DateTimeImmutable $now, AuditLog $audit): array
    {
        return $this->transaction(function () use ($values, $accountId, $now, $audit): array {
            $existing = $this->duplicateOf($values['name'], $values['country_id']);
            if ($existing !== null) {
                return ['existing' => $existing];
            }
            $stmt = $this->db->prepare(
                'INSERT INTO `partner` (`name`, `normalized_name`, `country_id`, `city`, `type`, `website`, `created_by`, `created_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $values['name'], self::normalise($values['name']), $values['country_id'], $values['city'], $values['type'], $values['website'],
                $accountId, $now->format('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->lastInsertId();
            $audit->record('create', 'partner', $id, null, $values);
            return ['id' => $id];
        });
    }
}
