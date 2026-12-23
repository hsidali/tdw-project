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
