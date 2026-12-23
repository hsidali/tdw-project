<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use Closure;

/**
 * A table for any list: the columns are given as header => how to get that
 * cell from a row, the rows as plain data. It looks like every TableView.
 *
 *     new DataTableView(['Nom' => fn(array $r) => $r['name']], $rows, 'Partenaires', 'Aucun partenaire.');
 *
 * A cell is a string (escaped), a View, or an array of those.
 */
final class DataTableView extends View
{
    /**
     * @param array<string, Closure(array): (string|View|array)> $columns by header
     * @param array<int, array<string, mixed>>                   $rows
     */
    public function __construct(
        private array $columns,
        private array $rows,
        private string $caption,
        private string $emptyMessage,
    ) {
    }

    public function render(): string
    {
        $rows = array_map(
            fn(array $row) => new CellsRowView(array_map(fn(Closure $cell) => $cell($row), array_values($this->columns))),
            $this->rows,
        );
        return (new TableView(array_keys($this->columns), $rows, $this->caption, $this->emptyMessage))->render();
    }
}
