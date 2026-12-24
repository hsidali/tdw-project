<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectFilters;
use App\Views\Components\Table\PagedTableView;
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
            'Projet' => fn(array $r) => new ElementView('div', new LinkView(Url::to('project', 'show', ['id' => $r['id']]), $r['title']), 'cell-wide'),
            'État' => fn(array $r) => [new StatusPillView($r['status']), $r['archived_at'] === null ? [] : [' ', new StatusPillView('archived')]],
            'Porteur' => fn(array $r) => $r['holder_name'] ?? '—',
        ];
        if ($this->national) {
            $columns['Établissement'] = fn(array $r) => $r['institution'];
        }
        $columns += [
            'Programme' => fn(array $r) => $r['program'] ?? '—',
            'Appel' => fn(array $r) => new ElementView('div', $r['call_title'] ?? '—', 'cell-wide'),
            'Type' => fn(array $r) => $r['type_label'] ?? '—',
            'Portée' => fn(array $r) => new ScopeTagView(ProjectFilters::SCOPES[$r['scope']]),
            'Soumis le' => fn(array $r) => $date($r['submitted_at']),
            'Décision le' => fn(array $r) => $date($r['decision_date']),
        ];
        return (new PagedTableView(
            $columns, $this->found, ['projet', 'projets'], 'Projets', 'Aucun projet ne correspond.',
            fn(int $page) => Url::to('table', 'index', $this->filters->toQuery() + ['page' => $page]),
        ))->render();
    }
}
