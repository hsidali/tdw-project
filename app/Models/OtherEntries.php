<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Core\Text;
use DateTimeImmutable;

/**
 * What holders typed because the list did not have it, for the admin to turn
 * into real reference entries. The texts are grouped however they are
 * written (case, accents, punctuation), the most frequent first. A group is
 * given a reference record, new or existing, and its records are linked to
 * it instead of keeping their text.
 *
 * A record is linked only when the reference record can be used there
 * (fits()); otherwise it keeps its text and stays in the list.
 */
abstract class OtherEntries extends Model
{
    /** The tab, and the heading of the column that says where a text was typed. */
    public const TITLE = '';
    public const CONTEXT_HEADING = '';

    /**
     * One row per record that has such a text.
     *
     * @return array<int, array<string, mixed>> type ('project' or 'intention'), id, title, institution, where, text, and what fits() and relink() need
     */
    abstract protected function entries(): array;

    /** The reference table the texts belong to. */
    abstract public function reference(): ReferenceModel;

    /** @return array<string, string> the form of a new reference record, filled from a group */
    abstract public function prefill(array $group): array;

    /** @return array<int, string> the existing records that fit at least one record of the group, id => label */
    abstract public function targets(array $group): array;

    /** Whether a record may be linked to a reference record (its columns). */
    abstract protected function fits(array $entry, array $target): bool;

    /** @return array<string, string> the error, by field, when a new record would fit none of the group */
    abstract protected function misfit(): array;

    /** Links one record to a reference record and audit-logs it. False when its text changed meanwhile. */
    abstract protected function relink(array $entry, array $target, AuditLog $audit): bool;

    /** @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} one page of groups(), like Model::paginate() */
    public function list(int $page): array
    {
        $perPage = 10;
        $groups = array_values($this->groups());
        $pages = max(1, (int) ceil(count($groups) / $perPage));
        $page = max(1, min($page, $pages));
        return ['rows' => array_slice($groups, ($page - 1) * $perPage, $perPage), 'total' => count($groups), 'page' => $page, 'pages' => $pages];
    }

    /** @return array{id: string, text: string, count: int, where: string, entries: array<int, array<string, mixed>>}|null */
    public function group(string $id): ?array
    {
        return $this->groups()[$id] ?? null;
    }

    /**
     * Creates a reference record from a form and links the group to it.
     *
     * @param array<string, string> $typed
     * @return array{errors: array<string, string>}|array{linked: int, left: int} the errors by field (nothing done), or how many records were linked and left
     */
    public function create(array $group, array $typed, int $accountId, DateTimeImmutable $now, AuditLog $audit): array
    {
        [$values, $errors] = $this->reference()->check($typed);
        if ($errors === [] && !$this->fitsSome($group, $values)) {
            $errors = $this->misfit();
        }
        if ($errors !== []) {
            return ['errors' => $errors];
        }
        return $this->transaction(function () use ($group, $values, $accountId, $now, $audit): array {
            $id = $this->reference()->add($values, $accountId, $now, $audit);
            return $this->relinkAll($group, ['id' => $id] + $values, $audit);
        });
    }

    /** @return array{linked: int, left: int}|null null when $targetId is not one of targets() */
    public function link(array $group, int $targetId, AuditLog $audit): ?array
    {
        if (!isset($this->targets($group)[$targetId])) {
            return null;
        }
        return $this->transaction(fn(): array => $this->relinkAll($group, $this->reference()->find($targetId), $audit));
    }

    /** Whether a reference record fits at least one record of the group. */
    protected function fitsSome(array $group, array $target): bool
    {
        foreach ($group['entries'] as $entry) {
            if ($this->fits($entry, $target)) {
                return true;
            }
        }
        return false;
    }

    private function relinkAll(array $group, array $target, AuditLog $audit): array
    {
        $linked = 0;
        foreach ($group['entries'] as $entry) {
            if ($this->fits($entry, $target) && $this->relink($entry, $target, $audit)) {
                $linked++;
            }
        }
        return ['linked' => $linked, 'left' => $group['count'] - $linked];
    }

    /** @return array<string, array{id: string, text: string, count: int, where: string, entries: array<int, array<string, mixed>>}> by id, the most frequent first */
    private function groups(): array
    {
        $byText = [];
        foreach ($this->entries() as $entry) {
            // A text without a letter or a digit has no words: it is compared as it is.
            $byText[implode(' ', Text::words($entry['text'])) ?: $entry['text']][] = $entry;
        }
        $groups = [];
        foreach ($byText as $key => $entries) {
            $spellings = array_count_values(array_column($entries, 'text'));
            ksort($spellings, SORT_STRING); // of two as frequent, the one with a capital
            arsort($spellings);
            $id = md5((string) $key);
            $groups[$id] = [
                'id' => $id, 'text' => (string) array_key_first($spellings), 'count' => count($entries),
                'where' => implode(', ', array_unique(array_column($entries, 'where'))), 'entries' => $entries,
            ];
        }
        uasort($groups, fn(array $a, array $b) => [$b['count'], $a['text']] <=> [$a['count'], $b['text']]);
        return $groups;
    }
}
