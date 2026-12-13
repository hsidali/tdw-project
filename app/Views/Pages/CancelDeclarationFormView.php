<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/** The form that cancels a submission declared by mistake: the reason is required and asked in a pop-up first. */
final class CancelDeclarationFormView extends View
{
    public function __construct(
        private string $action,
        private View $csrf,
        private View $reason,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<form method="post" action="{{action}}" class="card card-body mb-4" data-confirm="Annuler la déclaration de soumission ? Le projet repassera « En préparation » et redeviendra modifiable. L'annulation restera visible dans l'historique." novalidate>
    <h2 class="h5">Annuler la déclaration de soumission</h2>
    <p class="small text-body-secondary mb-2">À utiliser si la soumission a été déclarée par erreur. Impossible une fois le projet en évaluation.</p>
    {{csrf}}{{reason}}
    <div><button type="submit" class="btn btn-outline-danger">Annuler la déclaration</button></div>
</form>
HTML, ['action' => $this->action, 'csrf' => $this->csrf, 'reason' => $this->reason]);
    }
}
