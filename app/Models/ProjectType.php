<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/** The natures of a project (table `project_type`). */
final class ProjectType extends Model
{
    /**
     * The types not logically deleted, as id => label.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `label` FROM `project_type` WHERE `deleted_at` IS NULL ORDER BY `label`') as $r) {
            $options[(int) $r['id']] = $r['label'];
        }
        return $options;
    }
}
