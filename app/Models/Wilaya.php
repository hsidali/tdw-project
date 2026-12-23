<?php
declare(strict_types=1);

namespace App\Models;

/** The wilayas institutions are located in (table `wilaya`): part of their address, never a grouping. */
final class Wilaya extends ReferenceModel
{
    public const TABLE = 'wilaya';
    public const TITLE = 'Wilayas';
    public const SINGULAR = 'Wilaya';
    protected const ORDER = '`code`';

    public function fields(): array
    {
        return [
            new Field('code', 'Code', max: 2, unique: true, listed: true, pattern: ['/^\d{2}$/', 'Le code a deux chiffres, par exemple 05.']),
            new Field('name', 'Nom', max: 100, listed: true),
        ];
    }

    /** Projects have a wilaya through their institution, so an institution there is enough to keep it. */
    protected function usages(): array
    {
        return [['SELECT COUNT(*) FROM `institution` WHERE `wilaya_id` = ? AND `deleted_at` IS NULL', 'établissement', 'établissements']];
    }

    /**
     * The wilayas not logically deleted, as id => « code name ».
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `code`, `name` FROM `wilaya` WHERE `deleted_at` IS NULL ORDER BY `code`') as $r) {
            $options[(int) $r['id']] = $r['code'] . ' ' . $r['name'];
        }
        return $options;
    }
}
