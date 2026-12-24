<?php
declare(strict_types=1);

namespace App\Views\Components\Table;

use App\Core\View;
use Closure;

/**
 * The page links under a list: previous, the page numbers, next. Nothing when
 * there is only one page. In a long list, only the first page, the last one
 * and those around the current one; « … » stands for the others.
 *
 *     new PaginationView($page, $pages, fn(int $n) => Url::to('partner', 'index', ['page' => $n]));
 */
final class PaginationView extends View
{
    /** How many pages are listed on each side of the current one. */
    private const AROUND = 2;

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
        $last = 0;
        foreach (range(1, $this->pages) as $n) {
            if ($n !== 1 && $n !== $this->pages && abs($n - $this->page) > self::AROUND) {
                continue;
            }
            if ($n > $last + 1) {
                // « … » never stands for a single page: its number takes no more room.
                $links[] = $n === $last + 2 ? new PageLinkView(($this->url)($n - 1), (string) ($n - 1)) : new PageLinkView(null, '…');
            }
            $links[] = new PageLinkView(($this->url)($n), (string) $n, $n === $this->page);
            $last = $n;
        }
        if ($this->page < $this->pages) {
            $links[] = new PageLinkView(($this->url)($this->page + 1), 'Suivant');
        }
        return $this->fill('<nav aria-label="Pages" class="mt-3"><ul class="pagination flex-wrap">{{links}}</ul></nav>', ['links' => $links]);
    }
}
