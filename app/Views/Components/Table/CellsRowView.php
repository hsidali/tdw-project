<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/** One <tr> of a DataTableView. */
final class CellsRowView extends View
{
    /** @param array<int, string|View|array> $cells */
    public function __construct(private array $cells)
    {
    }

    public function render(): string
    {
        return $this->fill('<tr>{{cells}}</tr>', [
            'cells' => array_map(fn(string|View|array $cell) => new CellView($cell), $this->cells),
        ]);
    }
}
