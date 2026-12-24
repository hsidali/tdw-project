<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CauseChoiceView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\TextareaFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;

/** The form that abandons an intention: at least one failure cause, exactly one of them primary. */
final class IntentionAbandonView extends View
{
    /**
     * @param array<string, mixed>   $intention
     * @param array<int, array{id: int, label: string, description: string, is_other: bool}> $causes
     * @param int[]                  $chosen      Ids of the causes typed as chosen.
     * @param array<string, string>  $errors      Messages by field: causes, primary, other_text, note.
     */
    public function __construct(
        private string $csrfToken,
        private array $intention,
        private array $causes,
        private array $chosen,
        private ?int $primary,
        private string $otherText,
        private string $note,
        private array $errors,
    ) {
    }

    public function render(): string
    {
        $choices = [];
        foreach ($this->causes as $cause) {
            $choices[] = new CauseChoiceView($cause, in_array($cause['id'], $this->chosen, true), $cause['id'] === $this->primary, $this->otherText);
        }
        $errors = [];
        foreach (['causes', 'primary', 'other_text'] as $field) {
            if (isset($this->errors[$field])) {
                $errors[] = new AlertView('error', $this->errors[$field]);
            }
        }
        return $this->fill(<<<'HTML'
<h1 class="page-title">Abandonner l'intention</h1>
<p class="text-body-secondary mb-4">{{title}}</p>
<form method="post" action="{{action}}" data-confirm="{{confirm}}" novalidate>
    {{csrf}}
    {{errors}}
    <fieldset class="mb-3">
        <legend class="h6">Pourquoi abandonnez-vous cette idée ?</legend>
        <p class="form-text">Cochez au moins une cause et désignez-en une comme principale.</p>
        {{choices}}
    </fieldset>
    {{note}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-danger">Abandonner l'intention</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
{{modal}}
HTML, [
            'title'   => $this->intention['title'],
            'action'  => Url::to('intention', 'abandon', ['id' => (int) $this->intention['id']]),
            'cancel'  => Url::to('intention', 'index'),
            'confirm' => 'Abandonner cette intention ? Vous ne pourrez plus la rouvrir ni la convertir en projet.',
            'modal'   => new ConfirmModalView(),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'errors'  => $errors,
            'choices' => $choices,
            'note'    => new TextareaFieldView('note', 'Remarque (facultatif)', $this->note, $this->errors['note'] ?? null, false, 3),
        ]);
    }
}
