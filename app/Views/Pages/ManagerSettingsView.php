<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\SelectFieldView;

/** The institution settings form of a manager: how new holders are validated. */
final class ManagerSettingsView extends View
{
    private const MODES = [
        'auto'    => 'Automatique : le compte est actif dès que l\'e-mail est confirmé',
        'manager' => 'Par le gestionnaire : chaque compte attend votre approbation',
    ];

    public function __construct(
        private string $csrfToken,
        private string $acronym,
        private string $mode,
        private ?string $error,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<h1 class="h2 mb-1">Mon établissement</h1>
<p class="text-body-secondary mb-4">{{acronym}}</p>
<form method="post" action="{{action}}" novalidate>
    {{csrf}}
    {{mode}}
    <p class="form-text">Le changement ne s'applique qu'aux comptes dont l'adresse e-mail sera confirmée après l'enregistrement : les comptes déjà en attente le restent.</p>
    <button type="submit" class="btn btn-primary">Enregistrer</button>
</form>
HTML, [
            'acronym' => $this->acronym,
            'action'  => Url::to('manager', 'settings'),
            'csrf'    => new CsrfFieldView($this->csrfToken),
            'mode'    => new SelectFieldView('validation_mode', 'Validation des nouveaux porteurs', self::MODES, $this->mode, $this->error),
        ]);
    }
}
