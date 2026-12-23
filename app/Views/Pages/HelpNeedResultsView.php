<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Models\HelpRequest;
use App\Views\Components\Table\DataTableView;
use App\Views\Components\Table\PaginationView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\StatusPillView;
use DateTimeImmutable;

/** The help requests of the whole country, to read only: no button, no form. */
final class HelpNeedResultsView extends View
{
    /** @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from HelpNeedAnalysis::requests() */
    public function __construct(private array $found, private AnalysisFilters $filters)
    {
    }

    public function render(): string
    {
        $columns = [
            'Concerne' => fn(array $r) => [
                $r['intention_id'] === null
                    ? new LinkView(Url::to('project', 'show', ['id' => $r['project_id']]), $r['parent_title'])
                    : new LinkView(Url::to('intention', 'show', ['id' => $r['intention_id']]), $r['parent_title']),
                new ElementView('div', ($r['intention_id'] === null ? 'Projet' : 'Intention') . ' · ' . $r['holder_name'], 'small text-body-secondary'),
            ],
            'Établissement' => fn(array $r) => $r['institution'],
            'Besoin' => fn(array $r) => HelpRequest::NEEDS[$r['help_need']],
            'Message' => fn(array $r) => $r['message'],
            'Demandée le' => fn(array $r) => new ElementView('span', (new DateTimeImmutable($r['created_at']))->format('d/m/Y'), 'text-nowrap'),
            'État' => fn(array $r) => new StatusPillView($r['status']),
            'Réponse' => fn(array $r) => $r['handler_note'] ?? '—',
        ];
        $total = $this->found['total'];
        return $this->fill('<p class="text-body-secondary small">{{count}}</p>{{table}}{{pages}}', [
            'count' => $total . ($total > 1 ? ' demandes' : ' demande'),
            'table' => new DataTableView($columns, $this->found['rows'], 'Demandes d\'aide', 'Aucune demande d\'aide ne correspond.'),
            'pages' => new PaginationView(
                $this->found['page'], $this->found['pages'],
                fn(int $page) => Url::to('analysis', 'help', $this->filters->toQuery() + ['page' => $page]),
            ),
        ]);
    }
}
