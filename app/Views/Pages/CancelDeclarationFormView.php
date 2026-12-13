<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;

/**
 * The "Annuler la soumission" button and the pop-up it opens: a submission declared by mistake is
 * cancelled with a required reason. When the server refused the reason, the pop-up opens again
 * with its error (assets/js/open-modal.js opens any modal carrying data-open).
 */
final class CancelDeclarationFormView extends View
{
    public function __construct(
        private string $action,
        private View $csrf,
        private View $reason,
        private ?View $error,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancel-modal">Annuler la soumission</button>
<div class="modal fade" id="cancel-modal" tabindex="-1" aria-labelledby="cancel-title" aria-hidden="true"{{open}}>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="{{action}}" class="modal-content" novalidate>
            <div class="modal-header">
                <h2 class="modal-title h5" id="cancel-title">Annuler la soumission</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <p class="small text-body-secondary">À utiliser si la soumission a été déclarée par erreur. Le projet repassera « En préparation » et redeviendra modifiable. L'annulation restera visible dans l'historique. Impossible une fois le projet en évaluation.</p>
                {{error}}{{csrf}}{{reason}}
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fermer</button>
                <button type="submit" class="btn btn-danger">Annuler la soumission</button>
            </div>
        </form>
    </div>
</div>
HTML, [
            'action' => $this->action, 'csrf' => $this->csrf, 'reason' => $this->reason,
            'error' => $this->error ?? [], 'open' => $this->error === null ? '' : new \App\Views\Components\Form\AttributeView('data-open', '1'),
        ]);
    }
}
