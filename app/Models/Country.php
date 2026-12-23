<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The countries of the platform (table `country`). */
final class Country extends Model
{
    /** The names of the values of the `continent` column. */
    public const CONTINENTS = [
        'AF' => 'Afrique', 'EU' => 'Europe', 'AS' => 'Asie',
        'NA' => 'Amérique du Nord', 'SA' => 'Amérique du Sud', 'OC' => 'Océanie',
    ];

    /** Where the world map puts each continent: its centre, and the zoom that shows it whole. */
    public const CONTINENT_POSITIONS = [
        'AF' => ['lat' => 3.0, 'lng' => 19.0, 'zoom' => 3], 'EU' => ['lat' => 50.0, 'lng' => 12.0, 'zoom' => 4],
        'AS' => ['lat' => 35.0, 'lng' => 88.0, 'zoom' => 3], 'NA' => ['lat' => 46.0, 'lng' => -98.0, 'zoom' => 3],
        'SA' => ['lat' => -20.0, 'lng' => -60.0, 'zoom' => 3], 'OC' => ['lat' => -25.0, 'lng' => 140.0, 'zoom' => 4],
    ];

    /** @return array<string, mixed>|null a country that is not logically deleted */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `country` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * The countries not logically deleted, as id => name.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `name` FROM `country` WHERE `deleted_at` IS NULL ORDER BY `name`') as $r) {
            $options[(int) $r['id']] = $r['name'];
        }
        return $options;
    }
}
