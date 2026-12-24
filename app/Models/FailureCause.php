<?php
declare(strict_types=1);

namespace App\Models;

/** The shared list of failure causes (table `failure_cause`). */
final class FailureCause extends ReferenceModel
{
    public const TABLE = 'failure_cause';
    public const TITLE = 'Causes d\'échec';
    public const SINGULAR = 'Cause d\'échec';
    public const LABEL = 'label';
    protected const ORDER = '`is_other`, `label` COLLATE utf8mb4_unicode_ci';

    /** The flag that says where a cause may be chosen, by context. */
    public const FLAGS = ['abandon' => 'applies_abandon', 'non_submission' => 'applies_non_submission', 'refusal' => 'applies_refusal'];

    public function fields(): array
    {
        return [
            new Field('code', 'Code', max: 32, unique: true, pattern: ['/^[a-z0-9_]+$/', 'Le code n\'a que des lettres minuscules sans accent, des chiffres et « _ ».'], hint: 'Un identifiant court, par exemple budget.'),
            new Field('label', 'Nom', max: 100, listed: true),
            new Field('description', 'Description', required: false, max: 255),
            new Field('applies_abandon', 'Abandon d\'une intention', 'check', listed: true),
            new Field('applies_non_submission', 'Projet jamais soumis', 'check', listed: true),
            new Field('applies_refusal', 'Projet refusé', 'check', listed: true),
        ];
    }

    /** The free-text cause stays available in every context (see permanentReason). */
    protected function conflicts(array $values, ?int $id): array
    {
        $everywhere = $values['applies_abandon'] + $values['applies_non_submission'] + $values['applies_refusal'] === 3;
        return $everywhere || $id === null || $this->find($id)['is_other'] !== 1
            ? [] : ['label' => 'Cette cause laisse le porteur écrire la sienne : gardez les trois cases cochées.'];
    }

    protected function usages(): array
    {
        return Usages::activeWork(
            '`id` IN (SELECT `project_id` FROM `project_failure_cause` WHERE `cause_id` = ?)',
            '`id` IN (SELECT `intention_id` FROM `intention_failure_cause` WHERE `cause_id` = ?)',
        );
    }

    /** Without the free-text cause, a holder whose reason is not listed could no longer answer. */
    protected function permanentReason(array $record): ?string
    {
        return $record['is_other'] === 1 ? 'Cette cause laisse le porteur écrire la sienne : elle est toujours nécessaire.' : null;
    }

    /**
     * The causes a holder may choose when abandoning an intention, by id.
     *
     * @return array<int, array{id: int, label: string, description: string, is_other: bool}>
     */
    public function forAbandonment(): array
    {
        return $this->forContext('abandon');
    }

    /**
     * The causes that may be chosen in a context ('abandon', 'non_submission' or 'refusal'), by id.
     *
     * @return array<int, array{id: int, label: string, description: string, is_other: bool}>
     */
    public function forContext(string $context): array
    {
        $flag = self::FLAGS[$context];
        $rows = $this->db->query(
            "SELECT `id`, `label`, `description`, `is_other` FROM `failure_cause`
             WHERE `deleted_at` IS NULL AND `$flag` = 1 ORDER BY `is_other`, `label`"
        )->fetchAll();
        $causes = [];
        foreach ($rows as $r) {
            $causes[(int) $r['id']] = [
                'id' => (int) $r['id'], 'label' => $r['label'], 'description' => $r['description'], 'is_other' => (bool) $r['is_other'],
            ];
        }
        return $causes;
    }

    /**
     * The causes an intention was abandoned for, the primary one first.
     *
     * @return array<int, array{label: string, is_primary: bool, other_text: ?string}>
     */
    public function forIntention(int $intentionId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ic.`is_primary`, ic.`other_text`, c.`label`
             FROM `intention_failure_cause` ic JOIN `failure_cause` c ON c.`id` = ic.`cause_id`
             WHERE ic.`intention_id` = ? ORDER BY ic.`is_primary` DESC, c.`label`'
        );
        $stmt->execute([$intentionId]);
        return array_map(fn(array $r) => ['label' => $r['label'], 'is_primary' => (bool) $r['is_primary'], 'other_text' => $r['other_text']], $stmt->fetchAll());
    }

    /**
     * The causes a project was refused for.
     *
     * @return array{causes: array<int, ?string>, primary: ?int} the free text of each, by id
     */
    public function refusalOf(int $projectId): array
    {
        $stmt = $this->db->prepare('SELECT `cause_id`, `other_text`, `is_primary` FROM `project_failure_cause` WHERE `project_id` = ? AND `context` = \'refusal\' ORDER BY `cause_id`');
        $stmt->execute([$projectId]);
        $found = ['causes' => [], 'primary' => null];
        foreach ($stmt->fetchAll() as $row) {
            $found['causes'][$row['cause_id']] = $row['other_text'];
            $found['primary'] = $row['is_primary'] === 1 ? $row['cause_id'] : $found['primary'];
        }
        return $found;
    }

    /**
     * The causes recorded on a project (refusal or non-submission), the primary one first.
     *
     * @return array<int, array{context: string, label: string, is_primary: bool, other_text: ?string}>
     */
    public function forProject(int $projectId): array
    {
        $stmt = $this->db->prepare(
            'SELECT pc.`context`, pc.`is_primary`, pc.`other_text`, c.`label`
             FROM `project_failure_cause` pc JOIN `failure_cause` c ON c.`id` = pc.`cause_id`
             WHERE pc.`project_id` = ? ORDER BY pc.`context`, pc.`is_primary` DESC, c.`label`'
        );
        $stmt->execute([$projectId]);
        return array_map(fn(array $r) => ['context' => $r['context'], 'label' => $r['label'], 'is_primary' => (bool) $r['is_primary'], 'other_text' => $r['other_text']], $stmt->fetchAll());
    }
}
