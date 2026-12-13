<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;

/**
 * A data table: column headers, one row view per line, a caption for
 * screen readers, and a message instead of the table when there is no row.
 * On a narrow screen the table scrolls sideways inside its frame instead of
 * widening the page.
 *
 *     new TableView(['Appel', 'Date limite'], $rowViews, 'Appels ouverts', 'Aucun appel ouvert.');
 *
 * Each row view renders one <tr> with plain <td> cells.
 */
final class TableView extends View
{
    /**
     * @param string[] $headers
     * @param View[]   $rows
     */
    public function __construct(
        private array $headers,
        private array $rows,
        private string $caption,
        private string $emptyMessage,
    ) {
    }

    public function render(): string
    {
        if ($this->rows === []) {
            return $this->fill('<p class="empty-state">{{message}}</p>', ['message' => $this->emptyMessage]);
        }
        return $this->fill(<<<'HTML'
<div class="table-responsive data-table">
    <table class="table table-hover align-middle mb-0">
        <caption class="visually-hidden">{{caption}}</caption>
        <thead><tr>{{headers}}</tr></thead>
        <tbody>{{rows}}</tbody>
    </table>
</div>
HTML, [
            'caption' => $this->caption,
            'headers' => array_map(fn(string $h) => new HeaderCellView($h), $this->headers),
            'rows'    => $this->rows,
        ]);
    }
}
