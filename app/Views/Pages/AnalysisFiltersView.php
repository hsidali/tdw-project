<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\HiddenFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;

/**
 * The filters of the analysis, a plain GET form. A script sends it by Ajax
 * instead: assets/js/analysis.js for the charts, table-filters.js for the
 * two lists. Only the charts let the reader choose which causes count; a
 * list carries that choice along, for the way back.
 */
final class AnalysisFiltersView extends View
{
    /** @param array<string, array{0: string, 1: array<int|string, string>}> $choices field name => [label, value => label] */
    public function __construct(private string $action, private array $choices, private AnalysisFilters $filters)
    {
    }

    public function render(): string
    {
        $charts = $this->action === 'index';
        $current = $this->filters->toQuery();
        $fields = [];
        foreach ($this->choices as $name => [$label, $options]) {
            $fields[] = new SelectFieldView($name, $label, $options, $current[$name] ?? null, required: false, placeholder: 'Tous');
        }
        $fields[] = new FormFieldView('from', 'Du', 'date', $this->filters->from);
        $fields[] = new FormFieldView('to', 'Au', 'date', $this->filters->to);
        if ($charts) {
            $fields[] = new SelectFieldView('causes', 'Causes comptées', AnalysisFilters::CAUSES, $current['causes'] ?? 'all', required: false, placeholder: null);
        }
        $urls = $charts
            ? [
                new AttributeView('data-causes-url', Url::to('analysis', 'causes')),
                new AttributeView('data-comparisons-url', Url::to('analysis', 'comparisons')),
                new AttributeView('data-needs-url', Url::to('analysis', 'needs')),
            ]
            : new AttributeView('data-results-url', Url::to('analysis', $this->action . '_results'));

        return $this->fill(<<<'HTML'
<form id="{{id}}" method="get" action="index.php" class="filters"{{urls}}>
    <input type="hidden" name="controller" value="analysis">
    <input type="hidden" name="action" value="{{action}}">
    {{causes}}
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 gx-3">{{fields}}</div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        {{reset}}
    </div>
</form>
HTML, [
            'id'     => $charts ? 'analysis-form' : 'table-filters',
            'urls'   => $urls,
            'action' => $this->action,
            'causes' => !$charts && $this->filters->primaryOnly ? new HiddenFieldView('causes', 'primary') : [],
            'fields' => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'reset'  => new LinkView(Url::to('analysis', $this->action), 'Réinitialiser'),
        ]);
    }
}
