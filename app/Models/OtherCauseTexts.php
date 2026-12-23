<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Text;

/** The free texts of the "Other" failure cause, on abandoned intentions, never-submitted projects and refused projects. */
final class OtherCauseTexts extends OtherEntries
{
    public const TITLE = 'Causes « Autre »';
    public const CONTEXT_HEADING = 'Situations';

    /** The contexts, named as in FailureCause::FLAGS. */
    private const CONTEXTS = ['abandon' => 'Abandon', 'non_submission' => 'Non-soumission', 'refusal' => 'Refus'];

    protected function entries(): array
    {
        $rows = $this->db->query(
            'SELECT \'intention\' AS `type`, n.`id`, n.`title`, COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`) AS `institution`,
                    \'abandon\' AS `context`, c.`cause_id`, c.`other_text` AS `text`
             FROM `intention_failure_cause` c JOIN `failure_cause` f ON f.`id` = c.`cause_id` AND f.`is_other` = 1
             JOIN `intention` n ON n.`id` = c.`intention_id` JOIN `institution` i ON i.`id` = n.`institution_id`
             WHERE c.`other_text` IS NOT NULL
             UNION ALL
             SELECT \'project\', pr.`id`, pr.`title`, COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`), c.`context`, c.`cause_id`, c.`other_text`
             FROM `project_failure_cause` c JOIN `failure_cause` f ON f.`id` = c.`cause_id` AND f.`is_other` = 1
             JOIN `project` pr ON pr.`id` = c.`project_id` JOIN `institution` i ON i.`id` = pr.`institution_id`
             WHERE c.`other_text` IS NOT NULL'
        )->fetchAll();
        return array_map(fn(array $r) => $r + ['where' => self::CONTEXTS[$r['context']]], $rows);
    }

    public function reference(): FailureCause
    {
        return new FailureCause($this->db);
    }

    /** A code made from the words, and the boxes of the situations the text was typed in. */
    public function prefill(array $group): array
    {
        $code = preg_replace('/[^a-z0-9_]/', '', implode('_', Text::words($group['text'])));
        $form = ['code' => rtrim(substr($code, 0, 32), '_'), 'label' => mb_substr($group['text'], 0, 100)];
        foreach (array_column($group['entries'], 'context') as $context) {
            $form[FailureCause::FLAGS[$context]] = '1';
        }
        return $form;
    }

    public function targets(array $group): array
    {
        $causes = [];
        foreach (array_unique(array_column($group['entries'], 'context')) as $context) {
            $causes += $this->reference()->forContext($context);
        }
        return array_map(fn(array $cause) => $cause['label'], array_filter($causes, fn(array $cause) => !$cause['is_other']));
    }

    /** A cause may be used only in the situations it applies to. */
    protected function fits(array $entry, array $target): bool
    {
        return $target[FailureCause::FLAGS[$entry['context']]] === 1;
    }

    protected function misfit(): array
    {
        return ['label' => 'Cochez au moins une des situations où ce texte a été écrit.'];
    }

    /** A record that has the cause already loses its text only; the cause becomes the primary one if the text was. */
    protected function relink(array $entry, array $target, AuditLog $audit): bool
    {
        [$table, $where, $params] = $entry['type'] === 'intention'
            ? ['intention_failure_cause', '`intention_id` = ?', [$entry['id']]]
            : ['project_failure_cause', '`project_id` = ? AND `context` = ?', [$entry['id'], $entry['context']]];
        $stmt = $this->db->prepare("SELECT `cause_id`, `is_primary`, `other_text` FROM `$table` WHERE $where FOR UPDATE");
        $stmt->execute($params);
        $causes = array_column($stmt->fetchAll(), null, 'cause_id');
        $other = $causes[$entry['cause_id']] ?? null;
        if ($other === null || $other['other_text'] !== $entry['text']) {
            return false;
        }

        if (isset($causes[$target['id']])) {
            $this->db->prepare("DELETE FROM `$table` WHERE $where AND `cause_id` = ?")->execute([...$params, $entry['cause_id']]);
            if ($other['is_primary'] === 1) {
                $this->db->prepare("UPDATE `$table` SET `is_primary` = 1 WHERE $where AND `cause_id` = ?")->execute([...$params, $target['id']]);
            }
        } else {
            $this->db->prepare("UPDATE `$table` SET `cause_id` = ?, `other_text` = NULL WHERE $where AND `cause_id` = ?")
                ->execute([$target['id'], ...$params, $entry['cause_id']]);
        }
        $before = array_column($causes, 'is_primary', 'cause_id');
        $after = $before;
        unset($after[$entry['cause_id']]);
        $after[$target['id']] = max($before[$target['id']] ?? 0, $other['is_primary']);
        $audit->record('update', $entry['type'], $entry['id'],
            self::logged($entry['context'], $before, $entry['text']), self::logged($entry['context'], $after, null));
        return true;
    }

    /** @param array<int, int> $causes cause id => is primary */
    private static function logged(string $context, array $causes, ?string $otherText): array
    {
        ksort($causes);
        return ['context' => $context, 'causes' => array_keys($causes), 'primary_cause' => array_search(1, $causes, true) ?: null, 'other_text' => $otherText];
    }
}
