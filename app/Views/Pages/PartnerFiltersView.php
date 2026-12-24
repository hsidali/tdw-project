<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AnalysisFilters;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;

/**
 * The filters of the partner analysis, a plain GET form. Two scripts send it
 * by Ajax at each change: partner-analysis.js for the charts,
 * table-filters.js for the ranking (it finds the form by its id).
 */
final class PartnerFiltersView extends View
{
    /** @param array<string, array{0: string, 1: array<int|string, string>}> $choices field name => [label, value => label] */
    public function __construct(private array $choices, private AnalysisFilters $filters)
    {
    }

    public function render(): string
    {
        $current = $this->filters->toQuery();
        $fields = [];
        foreach ($this->choices as $name => [$label, $options]) {
            $fields[] = new SelectFieldView($name, $label, $options, $current[$name] ?? null, required: false, placeholder: 'Tous');
        }
        $fields[] = new FormFieldView('from', 'Du', 'date', $this->filters->from);
        $fields[] = new FormFieldView('to', 'Au', 'date', $this->filters->to);

        return $this->fill(<<<'HTML'
<form id="table-filters" method="get" action="index.php" class="filters" data-results-url="{{resultsUrl}}" data-figures-url="{{figuresUrl}}" data-places-url="{{placesUrl}}">
    <input type="hidden" name="controller" value="partner">
    <input type="hidden" name="action" value="index">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 gx-3">{{fields}}</div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        {{reset}}
    </div>
</form>
HTML, [
            'resultsUrl' => Url::to('partner', 'results'),
            'figuresUrl' => Url::to('partner', 'figures'),
            'placesUrl'  => Url::to('partner', 'places'),
            'fields'     => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'reset'      => new LinkView(Url::to('partner', 'index'), 'Réinitialiser'),
        ]);
    }
}
