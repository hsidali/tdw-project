<?php
declare(strict_types=1);

namespace App\Models;

/** The names of unlisted calls typed on projects (`project`.`other_call_name`). */
final class OtherCallNames extends OtherEntries
{
    public const TITLE = 'Appels non listés';
    public const CONTEXT_HEADING = 'Programmes';

    protected function entries(): array
    {
        return $this->db->query(
            'SELECT \'project\' AS `type`, pr.`id`, pr.`title`, COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`) AS `institution`,
                    COALESCE(NULLIF(p.`acronym`, \'\'), p.`name`, \'Sans programme\') AS `where`, pr.`other_call_name` AS `text`, pr.`program_id`
             FROM `project` pr
             JOIN `institution` i ON i.`id` = pr.`institution_id`
             LEFT JOIN `funding_program` p ON p.`id` = pr.`program_id` AND p.`deleted_at` IS NULL
             WHERE pr.`other_call_name` IS NOT NULL AND pr.`call_id` IS NULL ORDER BY pr.`id`'
        )->fetchAll();
    }

    public function reference(): Call
    {
        return new Call($this->db);
    }

    /** The program most projects of the group have, and the year when the text gives one. */
    public function prefill(array $group): array
    {
        $programs = array_count_values(array_filter(array_column($group['entries'], 'program_id')));
        arsort($programs);
        preg_match('/\b20\d\d\b/', $group['text'], $year);
        return ['title' => $group['text'], 'program_id' => (string) array_key_first($programs), 'year' => $year[0] ?? ''];
    }

    public function targets(array $group): array
    {
        $calls = array_filter($this->reference()->choices(), fn(array $call) => $this->fitsSome($group, $call));
        return array_map(fn(array $call) => $call['label'], $calls);
    }

    /** A project's program is its call's; one without a program takes it, as when a holder chooses a call. */
    protected function fits(array $entry, array $target): bool
    {
        return $entry['program_id'] === null || $entry['program_id'] === $target['program_id'];
    }

    protected function misfit(): array
    {
        return ['program_id' => 'Aucun projet de ce groupe n\'est dans ce programme : choisissez le leur.'];
    }

    protected function relink(array $entry, array $target, AuditLog $audit): bool
    {
        // updated_at stays: it says when the holder last worked on it (see Project::needingFollowUp).
        $stmt = $this->db->prepare(
            'UPDATE `project` SET `call_id` = ?, `program_id` = ?, `other_call_name` = NULL, `updated_at` = `updated_at`
             WHERE `id` = ? AND `call_id` IS NULL AND `other_call_name` = ? AND `program_id` <=> ?'
        );
        $stmt->execute([$target['id'], $target['program_id'], $entry['id'], $entry['text'], $entry['program_id']]);
        if ($stmt->rowCount() === 0) {
            return false;
        }
        $old = ['call_id' => null, 'program_id' => $entry['program_id'], 'other_call_name' => $entry['text']];
        $new = ['call_id' => $target['id'], 'program_id' => $target['program_id'], 'other_call_name' => null];
        $audit->record('update', 'project', $entry['id'], array_diff_assoc($old, $new), array_diff_assoc($new, $old));
        return true;
    }
}
