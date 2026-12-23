<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use Closure;

/**
 * The page links under a list: previous, every page number, next. Nothing
 * when there is only one page.
 *
 *     new PaginationView($page, $pages, fn(int $n) => Url::to('partner', 'index', ['page' => $n]));
 */
final class PaginationView extends View
{
    /** @param Closure(int): string $url the address of a page */
    public function __construct(private int $page, private int $pages, private Closure $url)
    {
    }

    public function render(): string
    {
        if ($this->pages < 2) {
            return '';
        }
        $links = [];
        if ($this->page > 1) {
            $links[] = new PageLinkView(($this->url)($this->page - 1), 'Précédent');
        }
        for ($n = 1; $n <= $this->pages; $n++) {
            $links[] = new PageLinkView(($this->url)($n), (string) $n, $n === $this->page);
        }
        if ($this->page < $this->pages) {
            $links[] = new PageLinkView(($this->url)($this->page + 1), 'Suivant');
        }
        return $this->fill('<nav aria-label="Pages" class="mt-3"><ul class="pagination flex-wrap">{{links}}</ul></nav>', ['links' => $links]);
    }
}
