<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\EvaluationFeedback;
use App\Views\Components\Form\CauseChoiceView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Form\TextareaFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;

/**
 * The form that records the funder's decision: accepted, or refused with its causes, plus a first evaluator comment.
 */
final class DecisionFormView extends View
{
    /**
     * @param array<string, mixed> $project
     * @param array<string, mixed> $typed   What the holder typed: outcome, decision_date, comment, causes (ids), primary, other_text, feedback_kind, feedback_body.
     * @param array<int, array{id: int, label: string, description: string, is_other: bool}> $causes Those valid for a refusal.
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
        $choices = [];
        foreach ($this->causes as $cause) {
            $choices[] = new CauseChoiceView(
                $cause, in_array($cause['id'], $this->typed['causes'], true), (string) $cause['id'] === $this->typed['primary'], $this->typed['other_text'],
            );
        }
        $t = $this->typed;
        return $this->fill(<<<'HTML'
<h1 class="page-title">Enregistrer la décision</h1>
<p class="text-body-secondary mb-4">{{title}}</p>
<form method="post" action="{{action}}" data-confirm="{{confirm}}" novalidate>
    {{csrf}}
    {{error}}
    {{outcome}}{{date}}{{comment}}
    <fieldset class="mb-3" id="refusal-causes">
        <legend class="h6">Causes du refus</legend>
        <p class="form-text">Cochez au moins une cause et désignez-en une comme principale.</p>
        {{choices}}
    </fieldset>
    <fieldset class="mb-3">
        <legend class="h6">Retour d'un évaluateur (facultatif)</legend>
        {{kind}}{{body}}
    </fieldset>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Enregistrer la décision</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
{{modal}}
HTML, [
            'title'   => $this->project['title'],
            'action'  => Url::to('project', 'decide', ['id' => $this->project['id']]),
            'cancel'  => Url::to('project', 'show', ['id' => $this->project['id']]),
            'confirm' => 'Enregistrer cette décision ? Elle est définitive : vous ne pourrez plus la changer.',
            'modal'   => new ConfirmModalView(),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'error'   => $this->error === null ? [] : new AlertView('error', $this->error),
            'outcome' => new SelectFieldView('outcome', 'La décision', ['accepted' => 'Accepté', 'refused' => 'Refusé'], $t['outcome']),
            'date'    => new FormFieldView('decision_date', 'Date de la décision', 'date', $t['decision_date'] === '' ? $this->today : $t['decision_date'], null, ['required' => true, 'max' => $this->today]),
            'comment' => new TextareaFieldView('comment', 'Commentaire (facultatif)', $t['comment'], null, false, 2),
            'choices' => $choices,
            'kind'    => new SelectFieldView('feedback_kind', 'Nature', EvaluationFeedback::KINDS, $t['feedback_kind'], null, false, [], null),
            'body'    => new TextareaFieldView('feedback_body', 'Texte', $t['feedback_body'], null, false, 3),
        ]);
    }
}
