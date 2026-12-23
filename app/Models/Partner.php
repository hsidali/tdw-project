<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Partner organisations (table `partner`). Two partners are the same when
 * their normalised names are equal in the same country: normalise() is used
 * by the duplicate check and by the search, so they always agree.
 */
final class Partner extends Model
{
    public const TYPES = [
        'university' => 'Université', 'research_center' => 'Centre de recherche', 'company' => 'Entreprise',
        'public_body' => 'Organisme public', 'other' => 'Autre',
    ];

    private const ACCENTS = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'œ' => 'oe', 'æ' => 'ae', 'ß' => 'ss',
    ];

    /** Words that say nothing about which organisation it is. */
    private const FILLERS = [
        'university', 'universite', 'universitat', 'universidad', 'universidade', 'universita',
        'of', 'de', 'du', 'des', 'la', 'le', 'les', 'the', 'and', 'et', 'd', 'l', 'di', 'da', 'do', 'del', 'von', 'der',
    ];

    /** "Université de Lund" and "Lund University" both give "lund". */
    public static function normalise(string $name): string
    {
        $text = strtr(mb_strtolower($name), self::ACCENTS);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_diff($words, self::FILLERS));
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

    /** The partner (even a logically deleted one: the unique key covers it) with this normalised name in this country, if any. */
    public function duplicateOf(string $name, int $countryId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `partner` WHERE `normalized_name` = ? AND `country_id` = ?');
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
