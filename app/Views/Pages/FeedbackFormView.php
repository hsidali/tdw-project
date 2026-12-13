<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** The form that adds an evaluator comment or recommendation: its fields are built by the page. */
final class FeedbackFormView extends View
{
    public function __construct(
        private string $action,
        private View $csrf,
        private View $kind,
        private View $date,
        private View $body,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" class="card card-body mb-4" novalidate>
    <h2 class="h5">Ajouter un retour d'évaluateur</h2>
    {{csrf}}{{kind}}{{date}}{{body}}
    <div><button type="submit" class="btn btn-outline-primary">Ajouter</button></div>
</form>
HTML, ['action' => $this->action, 'csrf' => $this->csrf, 'kind' => $this->kind, 'date' => $this->date, 'body' => $this->body]);
    }
}
