<?php
declare(strict_types=1);

namespace App\Models;

/** Institutions (table `institution`). Its manager and its validation mode are not in the admin's form. */
final class Institution extends ReferenceModel
{
    public const TABLE = 'institution';
    public const TITLE = 'Établissements';
    public const SINGULAR = 'Établissement';
    public const CAN_DEACTIVATE = true;
    public const LOGO_KIND = 'institution';
    public const TYPES = ['university' => 'Université', 'school' => 'École', 'research_center' => 'Centre de recherche', 'other' => 'Autre'];

    public function fields(): array
    {
        return [
            new Field('name', 'Nom', max: 255, listed: true),
            new Field('acronym', 'Sigle', required: false, max: 32, listed: true),
            new Field('type', 'Type', 'choice', options: self::TYPES, listed: true),
            new Field('region_id', 'Région', 'choice', options: (new Region($this->db))->options(), listed: true),
            new Field('wilaya_id', 'Wilaya', 'choice', options: (new Wilaya($this->db))->options(), listed: true),
            new Field('city', 'Ville', required: false, max: 100),
            new Field('address', 'Adresse', required: false, max: 255),
            new Field('lat', 'Latitude', 'decimal', required: false, min: -90, max: 90, hint: 'Par exemple 36.705.'),
            new Field('lng', 'Longitude', 'decimal', required: false, min: -180, max: 180),
        ];
    }

    /** Its accounts count too: they could still declare work in a deleted institution. */
    protected function usages(): array
    {
        return [
            ...Usages::activeWork('`institution_id` = ?', '`institution_id` = ?'),
            ['SELECT COUNT(*) FROM `account` WHERE `institution_id` = ? AND `deleted_at` IS NULL', 'compte', 'comptes'],
        ];
    }

    protected function conflicts(array $values, ?int $id): array
    {
        return ($values['lat'] === null) === ($values['lng'] === null) ? [] : ['lng' => 'Donnez la latitude et la longitude, ou aucune des deux.'];
    }

    /**
     * The institutions a new holder may choose, by name: not deleted, active.
     *
     * @return array<int, array{id: int, acronym: string, name: string, logo_path: ?string}>
     */
    public function selectable(): array
    {
        $rows = $this->db->query(
            'SELECT `id`, `acronym`, `name`, `logo_path` FROM `institution`
             WHERE `deleted_at` IS NULL AND `is_active` = 1 ORDER BY `acronym`, `name`'
        )->fetchAll();
        return array_map(fn(array $r) => ['id' => (int) $r['id']] + $r, $rows);
    }

    /**
     * The institutions not logically deleted, as id => acronym, to filter the
     * table by. A deactivated one stays: its projects are still there to find.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `acronym`, `name` FROM `institution` WHERE `deleted_at` IS NULL ORDER BY `acronym`, `name`') as $r) {
            $options[(int) $r['id']] = $r['acronym'] !== '' ? $r['acronym'] : $r['name'];
        }
        return $options;
    }

    /**
     * Switches how new holders are validated ('auto' or 'manager') and
     * audit-logs it. Accounts already waiting keep waiting: only the
     * accounts confirmed afterwards follow the new mode. Returns false when
     * the mode was already this one.
     */
    public function setValidationMode(int $id, string $mode, AuditLog $audit): bool
    {
        return $this->transaction(function () use ($id, $mode, $audit): bool {
            $stmt = $this->db->prepare('SELECT `validation_mode` FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL FOR UPDATE');
            $stmt->execute([$id]);
            $current = $stmt->fetchColumn();
            if ($current === false || $current === $mode) {
                return false;
            }
            $stmt = $this->db->prepare('UPDATE `institution` SET `validation_mode` = ? WHERE `id` = ?');
            $stmt->execute([$mode, $id]);
            $audit->record('update', 'institution', $id, ['validation_mode' => $current], ['validation_mode' => $mode]);
            return true;
        });
    }

    public function isSelectable(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM `institution` WHERE `id` = ? AND `deleted_at` IS NULL AND `is_active` = 1');
        $stmt->execute([$id]);
        return $stmt->fetchColumn() !== false;
    }
}
