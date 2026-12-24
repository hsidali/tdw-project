<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\PageHeaderView;

/** The form that moves a manager to another institution. */
final class ManagerAssignView extends View
{
    /**
     * @param array<string, mixed> $manager      a row of Account::find()
     * @param array<int, string>   $institutions id => label
     */
    public function __construct(private string $csrfToken, private array $manager, private array $institutions, private string $selected, private ?string $error)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
<form method="post" action="{{action}}" data-confirm="{{confirm}}" novalidate>
    {{csrf}}{{institution}}
    <div class="d-flex gap-2"><button type="submit" class="btn btn-primary">Enregistrer</button>{{cancel}}</div>
</form>
{{modal}}
HTML, [
            'header'      => new PageHeaderView('Établissement de ' . $this->manager['full_name'], 'Un établissement a un seul gestionnaire.'),
            'action'      => Url::to('account', 'assign', ['id' => $this->manager['id']]),
            'confirm'     => 'Changer l\'établissement de ' . $this->manager['full_name'] . ' ? Cette personne perdra l\'accès à son établissement actuel.',
            'modal'       => new ConfirmModalView(),
            'csrf'        => new CsrfFieldView($this->csrfToken),
            'institution' => new SelectFieldView('institution_id', 'Établissement', $this->institutions, $this->selected, $this->error),
            'cancel'      => new ButtonLinkView(Url::to('account', 'index'), 'Annuler', 'btn btn-outline-secondary'),
        ]);
    }
}
