<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\AccountFilters;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\LinkView;
use App\Views\Components\Ui\PageHeaderView;

/** The admin's page of accounts: the filters (sent by Ajax by table-filters.js), then the results it replaces. */
final class AccountsView extends View
{
    /**
     * @param array<string, string> $roles        the roles the reader may see
     * @param array<int, string>    $institutions id => label
     * @param string|null           $refusal      why the last deletion was refused
     */
    public function __construct(private array $roles, private array $institutions, private AccountFilters $filters, private View $results, private ?string $refusal)
    {
    }

    public function render(): string
    {
        $current = $this->filters->toQuery();
        $fields = [new FormFieldView('q', 'Recherche', 'search', $this->filters->q, attributes: ['maxlength' => 100], hint: 'Nom, nom d\'utilisateur ou e-mail')];
        foreach ([
            'role' => ['Rôle', $this->roles],
            'status' => ['État', AccountFilters::STATUSES],
            'institution' => ['Établissement', $this->institutions],
        ] as $name => [$label, $options]) {
            $fields[] = new SelectFieldView($name, $label, $options, $current[$name] ?? null, required: false, placeholder: 'Tous');
        }
        return $this->fill(<<<'HTML'
{{header}}
{{refusal}}
<p>{{add}}</p>
<form id="table-filters" method="get" action="index.php" data-results-url="{{resultsUrl}}" class="filters">
    <input type="hidden" name="controller" value="account">
    <input type="hidden" name="action" value="index">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 gx-3">{{fields}}</div>
    <div class="d-flex flex-wrap align-items-center gap-3">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        {{reset}}
    </div>
</form>
<div id="table-results" aria-live="polite">{{results}}</div>
{{modal}}
HTML, [
            'header'     => new PageHeaderView('Comptes', 'Les porteurs s\'inscrivent eux-mêmes ; vous créez les comptes des gestionnaires et du ministère.'),
            'refusal'    => $this->refusal === null ? [] : new AlertView('error', $this->refusal),
            'add'        => new ButtonLinkView(Url::to('account', 'new'), 'Créer un compte', 'btn btn-primary'),
            'resultsUrl' => Url::to('account', 'results'),
            'fields'     => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'reset'      => new LinkView(Url::to('account', 'index'), 'Réinitialiser'),
            'results'    => $this->results,
            'modal'      => new ConfirmModalView(),
        ]);
    }
}
