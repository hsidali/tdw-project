<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** What an audit log entry changed: a line per column, named as in the database, with its value before and after. */
final class AuditValuesView extends View
{
    /**
     * @param array<string, mixed>|null $old null when there was nothing before (a creation)
     * @param array<string, mixed>|null $new null when there is nothing after (a deletion)
     */
    public function __construct(private ?array $old, private ?array $new)
    {
    }

    public function render(): string
    {
        $columns = array_keys(($this->old ?? []) + ($this->new ?? []));
        if ($columns === []) {
            return '—';
        }
        return $this->fill('<table class="audit-values"><thead><tr><th scope="col">Champ</th><th scope="col">Avant</th><th scope="col">Après</th></tr></thead><tbody>{{lines}}</tbody></table>', [
            'lines' => array_map(fn(string $column) => new AuditValueRowView($column, self::show($this->old, $column), self::show($this->new, $column)), $columns),
        ]);
    }

    private static function show(?array $values, string $column): string
    {
        return match (true) {
            $values === null, !array_key_exists($column, $values) => '—',
            $values[$column] === null, $values[$column] === '' => '(vide)',
            is_string($values[$column]) => $values[$column],
            default => json_encode($values[$column], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        };
    }
}
