<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use Closure;

/**
 * One page of a list found by Model::paginate(): how many there are, the
 * table (see DataTableView), the page links.
 */
final class PagedTableView extends View
{
    /**
     * @param array<string, Closure(array): (string|View|array)> $columns by header
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found
     * @param array{0: string, 1: string} $unit the thing listed, one and several
     * @param Closure(int): string        $url  the address of a page
     */
    public function __construct(
        private array $columns,
        private array $found,
        private array $unit,
        private string $caption,
        private string $emptyMessage,
        private Closure $url,
    ) {
    }

    public function render(): string
    {
        $total = $this->found['total'];
        return $this->fill('<p class="text-body-secondary small">{{count}}</p>{{table}}{{pages}}', [
            'count' => $total . ' ' . $this->unit[$total > 1 ? 1 : 0],
            'table' => new DataTableView($this->columns, $this->found['rows'], $this->caption, $this->emptyMessage),
            'pages' => new PaginationView($this->found['page'], $this->found['pages'], $this->url),
        ]);
    }
}
