<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;

/**
 * The pop-up that asks "are you sure?". Put it once on a page; assets/js/confirm.js
 * opens it for any form carrying data-confirm="message" and posts the form on "Confirmer".
 */
final class ConfirmModalView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="modal fade" id="confirm-modal" tabindex="-1" aria-labelledby="confirm-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="confirm-title">{{title}}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body" id="confirm-message"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-primary" id="confirm-yes">Confirmer</button>
            </div>
        </div>
    </div>
</div>
HTML, ['title' => 'Confirmation']);
    }
}
