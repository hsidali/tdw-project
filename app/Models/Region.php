<?php
declare(strict_types=1);

namespace App\Models;

/** The regions institutions belong to (table `region`). */
final class Region extends ReferenceModel
{
    public const TABLE = 'region';
    public const TITLE = 'Régions';
    public const SINGULAR = 'Région';

    public function fields(): array
    {
        return [
            new Field('code', 'Code', max: 16, unique: true, listed: true, hint: 'Un identifiant court, par exemple CENTRE.'),
            new Field('name', 'Nom', max: 100, listed: true),
        ];
    }

    /** Projects have a region through their institution, so an institution there is enough to keep it. */
    protected function usages(): array
    {
        return [['SELECT COUNT(*) FROM `institution` WHERE `region_id` = ? AND `deleted_at` IS NULL', 'établissement', 'établissements']];
    }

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
