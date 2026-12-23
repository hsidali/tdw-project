<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\TabLinkView;

/** What holders typed under "Other", grouped by text, the most frequent first. */
final class OtherListView extends View
{
    /**
     * @param array<string, string> $tabs  ?kind= => title
     * @param string                $where the heading of the column that says where the text was typed
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from OtherEntries::list()
     */
    public function __construct(private array $tabs, private string $kind, private string $where, private array $found)
    {
    }

    public function render(): string
    {
        $tabs = [];
        foreach ($this->tabs as $kind => $title) {
            $tabs[] = new TabLinkView(Url::to('other', 'index', ['kind' => $kind]), $title, $kind === $this->kind);
        }
        return $this->fill(<<<'HTML'
{{header}}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Textes à revoir">{{tabs}}</nav>
{{table}}
HTML, [
            'header' => new PageHeaderView('Saisies « Autre »', 'Ce que les porteurs ont écrit faute de le trouver dans une liste. Ajoutez à la liste ce qui revient souvent.'),
            'tabs'   => $tabs,
            'table'  => new PagedTableView(
                [
                    'Texte' => fn(array $g) => $g['text'],
                    'Fréquence' => fn(array $g) => (string) $g['count'],
                    $this->where => fn(array $g) => $g['where'],
                    'Action' => fn(array $g) => new ButtonLinkView(Url::to('other', 'create', ['kind' => $this->kind, 'group' => $g['id']]), 'Traiter', 'btn btn-sm btn-outline-primary'),
                ],
                $this->found, ['texte', 'textes'], $this->tabs[$this->kind], 'Aucun texte à revoir.',
                fn(int $page) => Url::to('other', 'index', ['kind' => $this->kind, 'page' => $page]),
            ),
        ]);
    }
}
