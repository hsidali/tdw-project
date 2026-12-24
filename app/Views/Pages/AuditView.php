<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AuditFilters;
use App\Models\AuditTable;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\PageHeaderView;

/** The page of the audit log: the filters (sent by Ajax by table-filters.js), then the entries it replaces. */
final class AuditView extends View
{
    public function __construct(private AuditFilters $filters, private View $results)
    {
    }

    public function render(): string
    {
        $f = $this->filters;
        $fields = [
            new FormFieldView('q', 'Compte', 'search', $f->q, attributes: ['maxlength' => 100], hint: 'Nom ou nom d\'utilisateur'),
            new SelectFieldView('event', 'Action', AuditTable::ACTIONS, $f->event, required: false, placeholder: 'Toutes'),
            new SelectFieldView('type', 'Type d\'élément', AuditTable::TYPES, $f->type, required: false, placeholder: 'Tous'),
            new FormFieldView('record', 'Numéro de l\'élément', 'number', (string) $f->record, attributes: ['min' => 1]),
            new FormFieldView('from', 'Du', 'date', (string) $f->from),
            new FormFieldView('to', 'Au', 'date', (string) $f->to),
        ];
        return $this->fill(<<<'HTML'
{{header}}
<form id="table-filters" method="get" action="index.php" data-results-url="{{resultsUrl}}" class="filters">
    <input type="hidden" name="controller" value="audit">
    <input type="hidden" name="action" value="index">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 gx-3">{{fields}}</div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        {{reset}}
    </div>
</form>
<div id="table-results" aria-live="polite">{{results}}</div>
HTML, [
            'header'     => new PageHeaderView('Journal d\'audit', 'Chaque modification et chaque connexion : qui, quoi, quand, avec les valeurs avant et après.'),
            'resultsUrl' => Url::to('audit', 'results'),
            'fields'     => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'reset'      => new LinkView(Url::to('audit', 'index'), 'Réinitialiser'),
            'results'    => $this->results,
        ]);
    }
}
