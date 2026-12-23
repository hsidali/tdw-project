<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The regions institutions belong to (table `region`). */
final class Region extends Model
{
    /**
     * The regions not logically deleted, as id => name.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `name` FROM `region` WHERE `deleted_at` IS NULL ORDER BY `name`') as $r) {
            $options[(int) $r['id']] = $r['name'];
        }
        return $options;
    }
}
