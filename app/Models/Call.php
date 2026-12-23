<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

/**
 * Calls of the funding programs (table `call`, a reserved word: always in
 * backticks). Whether a call is open is computed from its deadline and
 * today's date, never stored.
 */
final class Call extends ReferenceModel implements Mergeable
{
    public const TABLE = 'call';
    public const TITLE = 'Appels';
    public const SINGULAR = 'Appel';
    public const LABEL = 'title';
    protected const ORDER = '`year` DESC, `title` COLLATE utf8mb4_unicode_ci';
    protected const HAS_CREATOR = true;
    public const MERGE_KIND = 'call';

    public function fields(): array
    {
        return [
            new Field('program_id', 'Programme de financement', 'choice', options: (new FundingProgram($this->db))->options(), listed: true),
            new Field('title', 'Titre', max: 255, listed: true),
            new Field('year', 'Année', 'number', min: 2000, max: 2100, listed: true),
            new Field('opens_at', 'Date d\'ouverture', 'date', required: false),
            new Field('deadline', 'Date limite', 'date', required: false, listed: true, hint: 'Laissez vide si l\'appel n\'a pas de date limite.'),
            new Field('results_expected_at', 'Résultats attendus le', 'date', required: false),
            new Field('description', 'Description', 'textarea', required: false, max: 5000, nullable: true),
        ];
    }

    protected function usages(): array
    {
        return Usages::activeWork('`call_id` = ?', '`call_id` = ?');
    }

    /** The calls of a deleted program are hidden with it. */
    protected function visible(): string
    {
        return '`deleted_at` IS NULL AND `program_id` IN (SELECT `id` FROM `funding_program` WHERE `deleted_at` IS NULL)';
    }

    /** The dates follow each other, and a call already chosen keeps its program: the project's program must stay the call's. */
    protected function conflicts(array $values, ?int $id): array
    {
        $errors = [];
        if ($values['opens_at'] !== null && $values['deadline'] !== null && $values['deadline'] < $values['opens_at']) {
            $errors['deadline'] = 'La date limite ne peut pas précéder la date d\'ouverture.';
        }
        if ($id !== null && $this->find($id)['program_id'] !== $values['program_id'] && $this->isChosen($id)) {
            $errors['program_id'] = 'Des projets ou des intentions ont choisi cet appel : son programme ne change plus.';
        }
        return $errors;
    }

    private function isChosen(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT EXISTS (SELECT 1 FROM `project` WHERE `call_id` = ?) OR EXISTS (SELECT 1 FROM `intention` WHERE `call_id` = ?)');
        $stmt->execute([$id, $id]);
        return (bool) $stmt->fetchColumn();
    }

    public function mergeChoices(): array
    {
        $choices = [];
        foreach ($this->db->query(
            'SELECT c.`id`, c.`title`, c.`year`, COALESCE(NULLIF(p.`acronym`, \'\'), p.`name`) AS `program`,
                    (SELECT COUNT(*) FROM `project` pr WHERE pr.`call_id` = c.`id`) AS `projects`
             FROM `call` c JOIN `funding_program` p ON p.`id` = c.`program_id`
             WHERE c.`deleted_at` IS NULL AND p.`deleted_at` IS NULL
             ORDER BY `program` COLLATE utf8mb4_unicode_ci, c.`year` DESC, c.`title` COLLATE utf8mb4_unicode_ci, c.`id`'
        ) as $r) {
            $choices[$r['id']] = "{$r['program']} · {$r['title']} ({$r['year']}) · {$r['projects']} projet" . ($r['projects'] > 1 ? 's' : '');
        }
        return $choices;
    }

    /**
     * Moves every project and intention of the duplicate to the call kept,
     * whatever their state, then deletes the duplicate logically. Both calls
     * must be of the same program: a project's program is its call's.
     */
    public function merge(int $keepId, int $duplicateId, int $accountId, DateTimeImmutable $now, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($keepId, $duplicateId, $accountId, $now, $audit): ?string {
            // Always locked in the same order, so two merges cannot block each other.
            $first = $this->lock(min($keepId, $duplicateId));
            $second = $this->lock(max($keepId, $duplicateId));
            if ($first === null || $second === null || $keepId === $duplicateId) {
                return 'Choisissez deux appels différents.';
            }
            if ($first['program_id'] !== $second['program_id']) {
                return 'Ces deux appels ne sont pas du même programme de financement : ils ne peuvent pas être fusionnés.';
            }
            $moved = [];
            foreach (['project', 'intention'] as $table) {
                $stmt = $this->db->prepare("SELECT `id` FROM `$table` WHERE `call_id` = ? ORDER BY `id` FOR UPDATE");
                $stmt->execute([$duplicateId]);
                $ids = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                // updated_at stays: it says when the holder last worked on it (see Project::needingFollowUp).
                $this->db->prepare("UPDATE `$table` SET `call_id` = ?, `updated_at` = `updated_at` WHERE `call_id` = ?")->execute([$keepId, $duplicateId]);
                foreach ($ids as $id) {
                    $audit->record('update', $table, $id, ['call_id' => $duplicateId], ['call_id' => $keepId]);
                }
                $moved[$table . 's'] = count($ids);
            }
            $refusal = $this->remove($duplicateId, $accountId, $now, $audit);
            $audit->record('merge', self::TABLE, $keepId, null, ['duplicate_id' => $duplicateId] + $moved);
            return $refusal;
        });
    }

    /**
     * The open calls on $today: deadline that day or later, or no deadline.
     * Nearest deadline first, calls without a deadline last. Logically
     * deleted calls, and calls of a logically deleted program, are left out.
     *
     * @return array<int, array{id: int, title: string, year: int, deadline: ?string, description: ?string, program_id: int, program_name: string, program_acronym: string, funder: string, scope_hint: ?string, website: ?string}>
     */
    public function openOn(DateTimeImmutable $today): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.`id`, c.`title`, c.`year`, c.`deadline`, c.`description`,
                    p.`id` AS `program_id`, p.`name` AS `program_name`, p.`acronym` AS `program_acronym`,
                    p.`funder`, p.`scope_hint`, p.`website`
             FROM `call` c
             JOIN `funding_program` p ON p.`id` = c.`program_id`
             WHERE c.`deleted_at` IS NULL
               AND p.`deleted_at` IS NULL
               AND (c.`deadline` IS NULL OR c.`deadline` >= ?)
             ORDER BY c.`deadline` IS NULL, c.`deadline`, c.`title`'
        );
        $stmt->execute([$today->format('Y-m-d')]);
        return $stmt->fetchAll();
    }

    /**
     * The calls not logically deleted (open or closed), as id => program_id
     * and id => label, for a drop-down list. A holder may link an idea to a
     * call whatever its deadline.
     *
     * @return array<int, array{program_id: int, label: string}> by call id
     */
    public function choices(): array
    {
        $choices = [];
        foreach ($this->db->query(
            'SELECT c.`id`, c.`program_id`, c.`title` FROM `call` c
             JOIN `funding_program` p ON p.`id` = c.`program_id`
             WHERE c.`deleted_at` IS NULL AND p.`deleted_at` IS NULL
             ORDER BY c.`year` DESC, c.`title`'
        ) as $r) {
            $choices[(int) $r['id']] = ['program_id' => (int) $r['program_id'], 'label' => $r['title']];
        }
        return $choices;
    }
}
