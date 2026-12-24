<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CauseChoiceView;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Ui\AlertView;
use App\Views\Components\Ui\ConfirmModalView;

/** The form that archives a project that was never submitted: at least one non-submission cause, exactly one primary. */
final class ArchiveFormView extends View
{
    public const CONFIRM = 'Archiver ce projet ? Il sera masqué de votre liste, mais il restera compté dans les statistiques. Seul le gestionnaire de l\'établissement pourra le désarchiver.';

    /**
     * @param array<string, mixed> $project
     * @param array<int, array{id: int, label: string, description: string, is_other: bool}> $causes Those valid for non-submission.
     * @param int[] $chosen
     */
    public function __construct(
        private string $csrfToken,
        private array $project,
        private array $causes,
        private array $chosen,
        private string $primary,
        private string $otherText,
        private ?string $error,
    ) {
    }

    public function render(): string
    {
        $choices = [];
        foreach ($this->causes as $cause) {
            $choices[] = new CauseChoiceView($cause, in_array($cause['id'], $this->chosen, true), (string) $cause['id'] === $this->primary, $this->otherText);
        }
        return $this->fill(<<<'HTML'
<h1 class="page-title">Archiver le projet</h1>
<p class="text-body-secondary mb-4">{{title}}</p>
<form method="post" action="{{action}}" data-confirm="{{confirm}}" novalidate>
    {{csrf}}
    {{error}}
    <fieldset class="mb-3">
        <legend class="h6">Pourquoi ce projet n'a-t-il jamais été soumis ?</legend>
        <p class="form-text">Cochez au moins une cause et désignez-en une comme principale.</p>
        {{choices}}
    </fieldset>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-danger">Archiver le projet</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
{{modal}}
HTML, [
            'title'   => $this->project['title'],
            'action'  => Url::to('project', 'archive', ['id' => $this->project['id']]),
            'cancel'  => Url::to('project', 'show', ['id' => $this->project['id']]),
            'confirm' => self::CONFIRM,
            'modal'   => new ConfirmModalView(),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'error'   => $this->error === null ? [] : new AlertView('error', $this->error),
            'choices' => $choices,
        ]);
    }
}
