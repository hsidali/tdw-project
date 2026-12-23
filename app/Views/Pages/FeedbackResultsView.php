<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Models\EvaluationFeedback;
use App\Views\Components\Table\DataTableView;
use App\Views\Components\Table\PaginationView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\StatusPillView;
use DateTimeImmutable;

/** The evaluators' comments and recommendations, each with its project. */
final class FeedbackResultsView extends View
{
    /** @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from FeedbackAnalysis::feedback() */
    public function __construct(private array $found, private AnalysisFilters $filters, private bool $national)
    {
    }

    public function render(): string
    {
        $columns = [
            'Reçu le' => fn(array $r) => new ElementView('span', (new DateTimeImmutable($r['received_on']))->format('d/m/Y'), 'text-nowrap'),
            'Nature' => fn(array $r) => EvaluationFeedback::KINDS[$r['kind']],
            'Retour' => fn(array $r) => $r['body'],
            'Projet' => fn(array $r) => new LinkView(Url::to('project', 'show', ['id' => $r['project_id']]), $r['project_title']),
            'État' => fn(array $r) => new StatusPillView($r['project_status']),
            'Programme' => fn(array $r) => $r['program'] ?? '—',
        ];
        if ($this->national) {
            $columns['Établissement'] = fn(array $r) => $r['institution'];
        }
        $total = $this->found['total'];
        return $this->fill('<p class="text-body-secondary small">{{count}}</p>{{table}}{{pages}}', [
            'count' => $total . ($total > 1 ? ' retours' : ' retour'),
            'table' => new DataTableView($columns, $this->found['rows'], 'Retours d\'évaluateurs', 'Aucun retour d\'évaluateur ne correspond.'),
            'pages' => new PaginationView(
                $this->found['page'], $this->found['pages'],
                fn(int $page) => Url::to('analysis', 'feedback', $this->filters->toQuery() + ['page' => $page]),
            ),
        ]);
    }
}
