<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Trash;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\PageHeaderView;
use App\Views\Components\Ui\TabLinkView;
use DateTimeImmutable;

/** The Trash: a tab per table with how many deleted records it has, and those of the current one. */
final class TrashView extends View
{
    /**
     * @param array<string, int> $counts from Trash::counts()
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from Trash::list()
     * @param string|null $refusal why the last restoration was refused
     */
    public function __construct(private string $csrfToken, private string $table, private array $counts, private array $found, private ?string $refusal)
    {
    }

    public function render(): string
    {
        $titles = Trash::titles();
        $tabs = [];
        foreach ($titles as $table => $title) {
            $label = $this->counts[$table] === 0 ? $title : "$title ({$this->counts[$table]})";
            $tabs[] = new TabLinkView(Url::to('trash', 'index', ['table' => $table]), $label, $table === $this->table);
        }
        return $this->fill(<<<'HTML'
{{header}}
<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Tables">{{tabs}}</nav>
{{refusal}}
{{table}}
{{modal}}
HTML, [
            'header'  => new PageHeaderView('Corbeille', 'Ce qui a été supprimé reste ici, et peut revenir tel qu\'il était.'),
            'tabs'    => $tabs,
            'refusal' => $this->refusal === null ? [] : new AlertView('error', $this->refusal),
            'table'   => new PagedTableView(
                [
                    'Élément' => fn(array $r) => $r['name'],
                    'Précision' => fn(array $r) => $r['detail'] === '' ? '—' : $r['detail'],
                    'Supprimé par' => fn(array $r) => $r['deleted_by'] ?? '—',
                    'Supprimé le' => fn(array $r) => new ElementView('span', (new DateTimeImmutable($r['deleted_at']))->format('d/m/Y H:i'), 'text-nowrap'),
                    'Action' => fn(array $r) => $this->button($r),
                ],
                $this->found, ['élément supprimé', 'éléments supprimés'], 'Corbeille : ' . $titles[$this->table], 'Rien de supprimé dans cette table.',
                fn(int $page) => Url::to('trash', 'index', ['table' => $this->table, 'page' => $page]),
            ),
            'modal'   => new ConfirmModalView(),
        ]);
    }

    private function button(array $record): View
    {
        return new PostButtonView(
            Url::to('trash', 'restore', ['table' => $this->table, 'id' => $record['id']]), new CsrfFieldView($this->csrfToken),
            'Restaurer', 'btn btn-sm btn-outline-primary',
            trim('Restaurer « ' . $record['name'] . ' » ? Cet élément sera de nouveau visible comme avant sa suppression. ' . Trash::note($this->table)),
        );
    }
}
