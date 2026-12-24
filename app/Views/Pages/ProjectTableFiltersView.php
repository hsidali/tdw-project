<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectFilters;
use App\Views\Components\Form\CheckboxFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;

/**
 * The search box and filters of the table of projects. A plain GET form:
 * assets/js/table-filters.js sends it by Ajax instead, and without
 * JavaScript the button reloads the page.
 */
final class ProjectTableFiltersView extends View
{
    /** @param array<string, array{0: string, 1: array<int|string, string>}> $choices field name => [label, value => label] */
    public function __construct(private array $choices, private ProjectFilters $filters)
    {
    }

    public function render(): string
    {
        $current = $this->filters->toQuery();
        $fields = [new FormFieldView('q', 'Recherche', 'search', $this->filters->q, attributes: ['maxlength' => 100], hint: 'Titre, établissement, porteur ou programme')];
        foreach ($this->choices as $name => [$label, $options]) {
            $fields[] = new SelectFieldView($name, $label, $options, $current[$name] ?? null, required: false, placeholder: 'Tous');
        }
        $fields[] = new SelectFieldView('date', 'La période porte sur la date', ProjectFilters::DATES, $this->filters->date, required: false, placeholder: null);
        $fields[] = new FormFieldView('from', 'Du', 'date', $this->filters->from);
        $fields[] = new FormFieldView('to', 'Au', 'date', $this->filters->to);

        return $this->fill(<<<'HTML'
<form id="table-filters" method="get" action="index.php" data-results-url="{{resultsUrl}}" class="filters">
    <input type="hidden" name="controller" value="table">
    <input type="hidden" name="action" value="index">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 gx-3">{{fields}}</div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        {{toggles}}
        <button type="submit" class="btn btn-primary">Filtrer</button>
        {{reset}}
    </div>
</form>
HTML, [
            'resultsUrl' => Url::to('table', 'results'),
            'toggles'    => [
                new CheckboxFieldView('previous', 'Afficher les appels clos des années précédentes', $this->filters->previousYears),
                new CheckboxFieldView('archived', 'Inclure les projets archivés', $this->filters->archived),
            ],
            'fields'     => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'reset'      => new LinkView(Url::to('table', 'index'), 'Réinitialiser'),
        ]);
    }
}
