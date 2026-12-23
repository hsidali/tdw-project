<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DateTimeImmutable;

/**
 * Base of the models of the reference tables: listing, adding, editing and
 * deleting a record, the same way for all of them. Each table says what is
 * particular to it: its names (the constants), its fields, what else it
 * checks, and what keeps a record from being deleted.
 *
 * Every read leaves out the logically deleted records, and every write goes
 * to the audit log. The table and column names in the SQL come from the
 * constants and fields of the classes, never from a request.
 */
abstract class ReferenceModel extends Model
{
    /** The table; also the record type written in the audit log. */
    public const TABLE = '';
    /** The heading of its list, and the name of one record. */
    public const TITLE = '';
    public const SINGULAR = '';
    /** The column that names a record in messages. */
    public const LABEL = 'name';
    /** How its list is sorted (SQL). The tables compare bytes: the collation puts « École » at E. */
    protected const ORDER = '`name` COLLATE utf8mb4_unicode_ci';
    /** Whether the table records who created each record. */
    protected const HAS_CREATOR = false;
    /** Whether a record can be deactivated: kept, but no longer offered (the `is_active` column). */
    public const CAN_DEACTIVATE = false;
    /** The kind of its logos (see Logo), null when its records have none. */
    public const LOGO_KIND = null;

    /** @return Field[] what the form asks */
    abstract public function fields(): array;

    /** Which records exist for the reader. */
    protected function visible(): string
    {
        return '`deleted_at` IS NULL';
    }

    /**
     * What a field cannot check alone: several fields together, or other records.
     *
     * @param array<string, string|int|null> $values the values, each already valid on its own
     * @param int|null $id the record being edited, null for a new one
     * @return array<string, string> error messages by field name
     */
    protected function conflicts(array $values, ?int $id): array
    {
        return [];
    }

    /**
     * What may still use a record. Each entry counts the rows that do (one
     * parameter, the record's id) and names them, one and several.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    abstract protected function usages(): array;

    /** Why this record can never be deleted, or null. */
    protected function permanentReason(array $record): ?string
    {
        return null;
    }

    /**
     * The usages by active work: projects not archived, and intentions not
     * archived either and not converted (their project counts instead).
     *
     * @param string $project   SQL condition on `project` with one parameter, the record's id
     * @param string $intention the same on `intention`
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    protected static function activeWork(string $project, string $intention): array
    {
        return [
            ["SELECT COUNT(*) FROM `project` WHERE $project AND `archived_at` IS NULL", 'projet actif', 'projets actifs'],
            ["SELECT COUNT(*) FROM `intention` WHERE $intention AND `archived_at` IS NULL AND `status` <> 'converted'", 'intention active', 'intentions actives'],
        ];
    }

    /** @return array<string, mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `' . static::TABLE . '` WHERE `id` = ? AND ' . $this->visible());
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} */
    public function list(int $page): array
    {
        return $this->paginate('SELECT * FROM `' . static::TABLE . '` WHERE ' . $this->visible(), [], static::ORDER . ', `id`', $page);
    }

    /**
     * Checks a whole form.
     *
     * @param array<string, string> $typed what was typed, by field name; a missing field is an empty one
     * @return array{0: array<string, string|int|null>, 1: array<string, string>} the values to store, and the errors by field name
     */
    public function check(array $typed, ?int $id = null): array
    {
        $values = [];
        $errors = [];
        foreach ($this->fields() as $field) {
            [$values[$field->name], $error] = $field->clean($typed[$field->name] ?? '');
            $error ??= $field->unique ? $this->takenError($field->name, $values[$field->name], $id) : null;
            if ($error !== null) {
                $errors[$field->name] = $error;
            }
        }
        return [$values, $errors === [] ? $this->conflicts($values, $id) : $errors];
    }

    /**
     * Adds a record from checked values.
     *
     * @param array<string, string|int|null> $values from check()
     * @return int its id
     */
    public function add(array $values, int $accountId, DateTimeImmutable $now, AuditLog $audit): int
    {
        return $this->transaction(function () use ($values, $accountId, $now, $audit): int {
            $row = $values + ['created_at' => $now->format('Y-m-d H:i:s')] + (static::HAS_CREATOR ? ['created_by' => $accountId] : []);
            $this->db->prepare(
                'INSERT INTO `' . static::TABLE . '` (`' . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')'
            )->execute(array_values($row));
            $id = (int) $this->db->lastInsertId();
            $audit->record('create', static::TABLE, $id, null, $values);
            return $id;
        });
    }

    /**
     * Saves checked values over a record; only what really changed is written and audited.
     *
     * @param array<string, string|int|null> $values from check()
     */
    public function change(int $id, array $values, AuditLog $audit): void
    {
        $this->transaction(function () use ($id, $values, $audit): void {
            $current = $this->lock($id);
            if ($current === null) {
                return;
            }
            $old = array_intersect_key($current, $values);
            $new = array_filter($values, fn(string|int|null $value, string $column) => $value !== $old[$column], ARRAY_FILTER_USE_BOTH);
            if ($new === []) {
                return;
            }
            $this->db->prepare(
                'UPDATE `' . static::TABLE . '` SET ' . implode(', ', array_map(fn(string $column) => "`$column` = ?", array_keys($new))) . ' WHERE `id` = ?'
            )->execute([...array_values($new), $id]);
            $audit->record('update', static::TABLE, $id, array_intersect_key($old, $new), $new);
        });
    }

    /**
     * Deletes a record logically: it is hidden everywhere, and kept in the
     * table. Refused while something still uses it.
     *
     * @return string|null null when done, otherwise why it was refused
     */
    public function remove(int $id, int $accountId, DateTimeImmutable $now, AuditLog $audit): ?string
    {
        return $this->transaction(function () use ($id, $accountId, $now, $audit): ?string {
            $record = $this->lock($id);
            if ($record === null) {
                return 'Cet élément n\'existe plus.';
            }
            $refusal = $this->permanentReason($record) ?? $this->inUse($id);
            if ($refusal !== null) {
                return $refusal;
            }
            $this->db->prepare('UPDATE `' . static::TABLE . '` SET `deleted_at` = ?, `deleted_by` = ? WHERE `id` = ?')
                ->execute([$now->format('Y-m-d H:i:s'), $accountId, $id]);
            $fields = array_map(fn(Field $f) => $f->name, $this->fields());
            $audit->record('soft_delete', static::TABLE, $id, array_intersect_key($record, array_flip($fields)), null);
            return null;
        });
    }

    /** Deactivates or reactivates a record (tables with CAN_DEACTIVATE only). */
    public function setActive(int $id, bool $active, AuditLog $audit): void
    {
        $this->change($id, ['is_active' => $active ? 1 : 0], $audit);
    }

    /** « Encore utilisé par 2 projets actifs, 1 intention active. », or null when nothing uses the record. */
    private function inUse(int $id): ?string
    {
        $users = [];
        foreach ($this->usages() as [$sql, $one, $several]) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            $count = (int) $stmt->fetchColumn();
            if ($count > 0) {
                $users[] = $count . ' ' . ($count > 1 ? $several : $one);
            }
        }
        return $users === [] ? null : 'Encore utilisé par ' . implode(', ', $users) . '.';
    }

    /** The record, locked until the end of the transaction. */
    private function lock(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM `' . static::TABLE . '` WHERE `id` = ? AND ' . $this->visible() . ' FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** The error when another record has this value. A deleted one counts: the unique key of the table covers it too. */
    private function takenError(string $column, string|int|null $value, ?int $id): ?string
    {
        $stmt = $this->db->prepare('SELECT `deleted_at` FROM `' . static::TABLE . "` WHERE `$column` = ? AND `id` <> ?");
        $stmt->execute([$value, $id ?? 0]);
        $other = $stmt->fetch();
        return match (true) {
            $other === false => null,
            $other['deleted_at'] !== null => 'Cette valeur était celle d\'un élément supprimé : choisissez-en une autre.',
            default => 'Cette valeur est déjà prise.',
        };
    }
}
