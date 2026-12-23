<?php
declare(strict_types=1);

namespace App\Models;

/** The natures of a project (table `project_type`). */
final class ProjectType extends ReferenceModel
{
    public const TABLE = 'project_type';
    public const TITLE = 'Types de projet';
    public const SINGULAR = 'Type de projet';
    public const LABEL = 'label';
    protected const ORDER = '`label` COLLATE utf8mb4_unicode_ci';

    public function fields(): array
    {
        return [
            new Field('label', 'Nom', max: 100, listed: true),
            new Field('description', 'Description', required: false, max: 255, listed: true),
        ];
    }

    protected function usages(): array
    {
        return Usages::activeWork('`project_type_id` = ?', '`project_type_id` = ?');
    }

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
