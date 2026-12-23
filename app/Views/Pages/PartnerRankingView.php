<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\LinkView;

/** The partners ranked by number of shared projects. */
final class PartnerRankingView extends View
{
    /** @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from PartnerAnalysis::ranking() */
    public function __construct(private array $found, private AnalysisFilters $filters, private bool $national)
    {
    }

    public function render(): string
    {
        $columns = [
            'Partenaire' => fn(array $r) => new LinkView(Url::to('partner', 'show', ['id' => $r['id']]), $r['name']),
            'Pays' => fn(array $r) => $r['country'],
            'Projets' => fn(array $r) => (string) $r['total'],
            'Soumis' => fn(array $r) => (string) $r['submitted'],
            'Acceptés' => fn(array $r) => (string) $r['accepted'],
        ];
        if ($this->national) {
            $columns['Établissements'] = fn(array $r) => (string) $r['institutions'];
        }
        return (new PagedTableView(
            $columns, $this->found, ['partenaire', 'partenaires'], 'Partenaires les plus actifs', 'Aucun partenaire ne correspond.',
            fn(int $page) => Url::to('partner', 'index', $this->filters->toQuery() + ['page' => $page]),
        ))->render();
    }
}
