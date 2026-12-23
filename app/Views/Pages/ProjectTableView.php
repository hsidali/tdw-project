<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Ui\PageHeaderView;

/** The page of the table of projects: the filters, then the results that Ajax replaces. */
final class ProjectTableView extends View
{
    public function __construct(private bool $national, private View $filters, private View $results)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
{{filters}}
<div id="table-results" aria-live="polite">{{results}}</div>
HTML, [
            'header'  => new PageHeaderView(
                $this->national ? 'Tableau national des projets' : 'Projets de l\'établissement',
                'Les appels ouverts d\'abord, puis les projets de l\'année.',
            ),
            'filters' => $this->filters,
            'results' => $this->results,
        ]);
    }
}
