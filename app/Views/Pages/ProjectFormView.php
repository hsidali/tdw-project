<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\AttributeView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;

/**
 * The form that declares or edits a project. Only the title, the scope and
 * the type are required. The budget block is shown only for a program that
 * asks for an estimate; assets/js/budget-block.js shows or hides it when the
 * program changes, by asking the server (Ajax).
 */
final class ProjectFormView extends View
{
    private const SCOPES = ['national' => 'National', 'international' => 'International'];
    private const STATES = ['draft' => 'Brouillon', 'preparation' => 'En préparation', 'submitted' => 'Soumis (un programme est alors obligatoire)'];
    private const CURRENCIES = ['DZD' => 'DZD (dinar)', 'EUR' => 'EUR (euro)', 'USD' => 'USD (dollar)'];

    /**
     * @param array<string, string>     $typed       What the holder typed, or the project's values.
     * @param array<string, string>     $errors      Error messages by field name.
     * @param array<int, string>        $types       id => label
     * @param array<int, string>        $programs    id => label
     * @param array<int, array{program_id: int, label: string}> $calls by call id
     * @param bool                      $showBudget  Whether the chosen program asks for a budget estimate.
     * @param string                    $action      Where the form posts.
     * @param string                    $budgetUrl   The Ajax address that says whether a program asks for a budget.
     * @param bool                      $creating    True on creation (the starting state is asked), false when editing.
     */
    public function __construct(
        private string $csrfToken,
        private array $typed,
        private array $errors,
        private array $types,
        private array $programs,
        private array $calls,
        private bool $showBudget,
        private string $action,
        private string $budgetUrl,
        private bool $creating,
        private ?int $projectId = null,
    ) {
    }

    public function render(): string
    {
        $t = $this->typed;
        $e = $this->errors;
        return $this->fill(<<<'HTML'
<h1 class="page-title">{{heading}}</h1>
<p class="text-body-secondary">Seuls le titre, la portée et le type sont obligatoires : le reste peut être complété plus tard, tant que le projet est un brouillon ou en préparation. Un projet soumis ne peut plus être modifié.</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{title}}
    {{summary}}
    {{scope}}
    {{type}}
    {{state}}
    {{program}}
    {{call}}
    {{otherCall}}
    <div id="budget-block" data-url="{{budgetUrl}}" class="{{budgetClass}}">
        <div class="row">
            <div class="col-md-8">{{budget}}</div>
            <div class="col-md-4">{{currency}}</div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-6">{{start}}</div>
        <div class="col-md-6">{{end}}</div>
    </div>
    {{team}}
    {{partners}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
HTML, [
            'heading'     => $this->creating ? 'Déclarer un projet' : 'Modifier le projet',
            'action'      => $this->action,
            'cancel'      => $this->creating ? Url::to('project', 'index') : Url::to('project', 'show', ['id' => $this->projectId]),
            'partners'    => $this->creating ? '' : new ButtonLinkView(Url::to('project', 'partners', ['id' => $this->projectId]), 'Gérer les partenaires', 'btn btn-outline-primary mb-3'),
            'budgetUrl'   => $this->budgetUrl,
            'budgetClass' => $this->showBudget ? '' : 'd-none',
            'csrf'        => new CsrfFieldView($this->csrfToken),
            'title'       => new FormFieldView('title', 'Titre', value: $t['title'] ?? '', error: $e['title'] ?? null, attributes: ['required' => true, 'maxlength' => 255]),
            'summary'     => new TextareaFieldView('summary', 'Résumé (facultatif)', $t['summary'] ?? '', $e['summary'] ?? null),
            'scope'       => new SelectFieldView('scope', 'Portée', self::SCOPES, $t['scope'] ?? null, $e['scope'] ?? null),
            'type'        => new SelectFieldView('project_type_id', 'Type', $this->types, $t['project_type_id'] ?? null, $e['project_type_id'] ?? null),
            'state'       => $this->creating ? new SelectFieldView('status', 'État de départ', self::STATES, $t['status'] ?? 'draft', $e['status'] ?? null) : '',
            'program'     => new SelectFieldView('program_id', 'Programme de financement (obligatoire pour un projet soumis)', $this->programs, $t['program_id'] ?? null, $e['program_id'] ?? null, false),
            'call'        => new SelectFieldView(
                'call_id', 'Appel (facultatif)',
                array_map(fn(array $c) => $c['label'], $this->calls),
                $t['call_id'] ?? null, $e['call_id'] ?? null, false,
                array_map(fn(array $c) => ['data-program' => $c['program_id']], $this->calls),
            ),
            'otherCall'   => new FormFieldView('other_call_name', 'Appel absent de la liste : son nom (facultatif)', value: $t['other_call_name'] ?? '', error: $e['other_call_name'] ?? null, attributes: ['maxlength' => 255]),
            'budget'      => new FormFieldView('estimated_budget', 'Budget estimé', value: $t['estimated_budget'] ?? '', error: $e['estimated_budget'] ?? null, attributes: ['inputmode' => 'decimal']),
            'currency'    => new SelectFieldView('currency', 'Devise', self::CURRENCIES, $t['currency'] ?? null, $e['currency'] ?? null, false),
            'start'       => new FormFieldView('start_date', 'Début prévu (facultatif)', 'date', $t['start_date'] ?? '', $e['start_date'] ?? null),
            'end'         => new FormFieldView('end_date', 'Fin prévue (facultatif)', 'date', $t['end_date'] ?? '', $e['end_date'] ?? null),
            'team'        => new TextareaFieldView('team_note', 'Équipe (facultatif)', $t['team_note'] ?? '', $e['team_note'] ?? null, false, 3),
        ]);
    }
}
