<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\FormFieldView;
use App\Views\Components\Form\SelectFieldView;

/** The form with which a manager creates a call: program, title, year, opening date and deadline (or none). */
final class CallFormView extends View
{
    /**
     * @param array<string, string> $typed    What the manager typed, to show again.
     * @param array<string, string> $errors   Error messages by field name.
     * @param array<int, string>    $programs id => label
     */
    public function __construct(
        private string $csrfToken,
        private array $typed,
        private array $errors,
        private array $programs,
    ) {
    }

    public function render(): string
    {
        $t = $this->typed;
        $e = $this->errors;
        return $this->fill(<<<'HTML'
<h1 class="page-title">Créer un appel</h1>
<p class="text-body-secondary">Un appel est national : il est visible de tous les établissements. Sans date limite, il reste ouvert.</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{program}}
    {{title}}
    {{year}}
    {{opens}}
    {{deadline}}
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">Créer l'appel</button>
        <a class="btn btn-outline-secondary" href="{{cancel}}">Annuler</a>
    </div>
</form>
HTML, [
            'action'   => Url::to('call', 'new'),
            'cancel'   => Url::to('call', 'open'),
            'csrf'     => new CsrfFieldView($this->csrfToken),
            'program'  => new SelectFieldView('program_id', 'Programme de financement', $this->programs, $t['program_id'] ?? null, $e['program_id'] ?? null),
            'title'    => new FormFieldView('title', 'Titre', value: $t['title'] ?? '', error: $e['title'] ?? null, attributes: ['required' => true, 'maxlength' => 255]),
            'year'     => new FormFieldView('year', 'Année', 'number', $t['year'] ?? '', $e['year'] ?? null, ['required' => true, 'min' => 2000, 'max' => 2100]),
            'opens'    => new FormFieldView('opens_at', 'Date d\'ouverture (facultatif)', 'date', $t['opens_at'] ?? '', $e['opens_at'] ?? null),
            'deadline' => new FormFieldView('deadline', 'Date limite (facultatif)', 'date', $t['deadline'] ?? '', $e['deadline'] ?? null, hint: 'Laissez vide si l\'appel n\'a pas de date limite.'),
        ]);
    }
}
