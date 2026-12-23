<?php
declare(strict_types=1);

namespace App\Models;

/** Funding programs (table `funding_program`). */
final class FundingProgram extends ReferenceModel
{
    public const TABLE = 'funding_program';
    public const TITLE = 'Programmes de financement';
    public const SINGULAR = 'Programme';
    protected const HAS_CREATOR = true;

    public function fields(): array
    {
        return [
            new Field('name', 'Nom', max: 255, listed: true),
            new Field('acronym', 'Sigle', required: false, max: 32, listed: true),
            new Field('funder', 'Financeur', required: false, max: 255, listed: true),
            new Field('budget_mode', 'Budget', 'choice', options: ['estimate' => 'Estimation demandée au porteur', 'none' => 'Montants fixés par le programme'], listed: true),
            new Field('scope_hint', 'Portée habituelle', 'choice', required: false, options: ProjectFilters::SCOPES),
            new Field('description', 'Description', 'textarea', required: false, max: 5000, nullable: true),
            new Field('website', 'Site web', 'url', required: false, max: 255, nullable: true),
        ];
    }

    protected function usages(): array
    {
        return Usages::activeWork('`program_id` = ?', '`program_id` = ?');
    }

    /**
     * The programs not logically deleted, by acronym.
     *
     * @return array<int, array{id: int, name: string, acronym: string, description: ?string, funder: string, scope_hint: ?string, website: ?string}>
     */
    public function listActive(): array
    {
        $rows = $this->db->query(
            'SELECT `id`, `name`, `acronym`, `description`, `funder`, `scope_hint`, `website`
             FROM `funding_program` WHERE `deleted_at` IS NULL ORDER BY `acronym`, `name`'
        )->fetchAll();
        return array_map(fn(array $r) => ['id' => (int) $r['id']] + $r, $rows);
    }

    /** 'none' or 'estimate' for a program not logically deleted; null for any other id. */
    public function budgetMode(int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT `budget_mode` FROM `funding_program` WHERE `id` = ? AND `deleted_at` IS NULL');
        $stmt->execute([$id]);
        $mode = $stmt->fetchColumn();
        return $mode === false ? null : $mode;
    }

    /**
     * The programs not logically deleted, as id => acronym (or name) for a drop-down list.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->listActive() as $p) {
            $options[$p['id']] = $p['acronym'] !== '' ? $p['acronym'] : $p['name'];
        }
        return $options;
    }
}
