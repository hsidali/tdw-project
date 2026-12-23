<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectFilters;
use App\Views\Components\Table\DataTableView;
use App\Views\Components\Table\PaginationView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\ScopeTagView;
use App\Views\Components\Ui\StatusPillView;
use DateTimeImmutable;

/** The results of the table of projects. */
final class ProjectTableResultsView extends View
{
    /** @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from ProjectTable::search() */
    public function __construct(private array $found, private ProjectFilters $filters, private bool $national)
    {
    }

    public function render(): string
    {
        $date = fn(?string $day): string|View => $day === null ? '—' : new ElementView('span', (new DateTimeImmutable($day))->format('d/m/Y'), 'text-nowrap');
        $columns = [
            'Projet' => fn(array $r) => new LinkView(Url::to('project', 'show', ['id' => $r['id']]), $r['title']),
            'Porteur' => fn(array $r) => $r['holder_name'],
        ];
        if ($this->national) {
            $columns['Établissement'] = fn(array $r) => $r['institution'];
        }
        $columns += [
            'Programme' => fn(array $r) => $r['program'] ?? '—',
            'Appel' => fn(array $r) => $r['call_title'] ?? '—',
            'Type' => fn(array $r) => $r['type_label'],
            'Portée' => fn(array $r) => new ScopeTagView(ProjectFilters::SCOPES[$r['scope']]),
            'État' => fn(array $r) => [new StatusPillView($r['status']), $r['archived_at'] === null ? [] : [' ', new StatusPillView('archived')]],
            'Soumis le' => fn(array $r) => $date($r['submitted_at']),
            'Décision le' => fn(array $r) => $date($r['decision_date']),
        ];
        $total = $this->found['total'];
        return $this->fill('<p class="text-body-secondary small">{{count}}</p>{{table}}{{pages}}', [
            'count' => $total . ($total > 1 ? ' projets' : ' projet'),
            'table' => new DataTableView($columns, $this->found['rows'], 'Projets', 'Aucun projet ne correspond.'),
            'pages' => new PaginationView(
                $this->found['page'], $this->found['pages'],
                fn(int $page) => Url::to('table', 'index', $this->filters->toQuery() + ['page' => $page]),
            ),
        ]);
    }
}
