<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** The form that declares a project's new state: its fields are built by the page. */
final class DeclarationFormView extends View
{
    public function __construct(
        private string $action,
        private View $csrf,
        private View $state,
        private View $date,
        private View $comment,
        /** The attributes that make the form ask for a confirmation, or an empty array. */
        private View|array $confirm = [],
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" class="card card-body mb-4" novalidate{{confirm}}>
    <h2 class="h5">Déclarer un nouvel état</h2>
    {{csrf}}{{state}}{{date}}{{comment}}
    <div><button type="submit" class="btn btn-primary">Enregistrer la déclaration</button></div>
</form>
HTML, [
            'action' => $this->action, 'csrf' => $this->csrf, 'state' => $this->state,
            'date' => $this->date, 'comment' => $this->comment, 'confirm' => $this->confirm,
        ]);
    }
}
