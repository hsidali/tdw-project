<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\ProjectFilters;
use App\Views\Components\Form\CauseChoiceView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;

/**
 * The form that corrects a project: its state, the dates and the causes that
 * go with it, and why. Each fieldset names the states it is for
 * (data-states); assets/js/correction-form.js hides the others.
 */
final class CorrectionFormView extends View
{
    /**
     * @param array<string, mixed> $project
     * @param array{status: string, submitted_at: string, decision_date: string, causes: int[], primary: string, other_text: string, reason: string} $typed
     * @param array<int, array{id: int, label: string, description: string, is_other: bool}> $causes those valid for a refusal
     */
    public function __construct(
        private string $csrfToken,
        private array $project,
        private array $typed,
        private array $causes,
        private ?string $error,
        private string $today,
    ) {
    }

    public function render(): string
    {
        $t = $this->typed;
        $choices = [];
        foreach ($this->causes as $cause) {
            $choices[] = new CauseChoiceView($cause, in_array($cause['id'], $t['causes'], true), (string) $cause['id'] === $t['primary'], $t['other_text']);
        }
        $date = fn(string $name, string $label): View => new FormFieldView($name, $label, 'date', $t[$name], null, ['required' => true, 'max' => $this->today]);
        return $this->fill(<<<'HTML'
<h1 class="page-title">Corriger un projet</h1>
<p class="text-body-secondary mb-4">{{title}}</p>
<p>Pour une erreur que ni le porteur ni le gestionnaire ne peuvent annuler. Donnez l'état réel du projet : l'ordre habituel des étapes n'est pas vérifié. Les dates et les causes de refus qui ne vont pas avec cet état sont effacées.</p>
<form method="post" action="{{action}}" id="correction-form" data-confirm="{{confirm}}" novalidate>
    {{csrf}}
    {{error}}
    {{status}}
    <fieldset data-states="submitted evaluation accepted refused">{{submitted}}</fieldset>
    <fieldset data-states="accepted refused">{{decided}}</fieldset>
    <fieldset class="mb-3" data-states="refused">
        <legend class="h6">Causes du refus</legend>
        <p class="form-text">Cochez au moins une cause et désignez-en une comme principale.</p>
        {{choices}}
    </fieldset>
    {{reason}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-danger">Corriger le projet</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
{{modal}}
HTML, [
            'title'     => $this->project['title'],
            'action'    => Url::to('correction', 'new', ['id' => $this->project['id']]),
            'cancel'    => Url::to('project', 'show', ['id' => $this->project['id']]),
            'confirm'   => 'Corriger ce projet ? Les statistiques changent aussitôt, et la correction reste visible dans l\'historique du projet, avec son motif.',
            'modal'     => new ConfirmModalView(),
            'csrf'      => new CsrfFieldView($this->csrfToken),
            'error'     => $this->error === null ? [] : new AlertView('error', $this->error),
            'status'    => new SelectFieldView('status', 'État du projet', ProjectFilters::STATES, $t['status'], placeholder: null),
            'submitted' => $date('submitted_at', 'Date de soumission'),
            'decided'   => $date('decision_date', 'Date de la décision'),
            'choices'   => $choices,
            'reason'    => new TextareaFieldView('reason', 'Motif de la correction', $t['reason'], null, true, 3, 'Le porteur le lira dans l\'historique du projet.'),
        ]);
    }
}
