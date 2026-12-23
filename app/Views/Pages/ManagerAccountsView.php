<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Table\HolderRowView;
use App\Views\Components\Table\PendingAccountRowView;
use App\Views\Components\Table\TableView;
use App\Views\Components\Ui\ConfirmModalView;
use App\Views\Components\Ui\PageHeaderView;

/** The holders of a manager's institution: the accounts to approve or reject, then the active and suspended ones. */
final class ManagerAccountsView extends View
{
    /**
     * @param array<int, array<string, mixed>> $pending Accounts waiting for approval.
     * @param array<int, array<string, mixed>> $holders Active and suspended accounts.
     * @param array<int, string> $errors Rejection reason errors by account id.
     * @param array<int, string> $typed  Reasons typed, by account id.
     */
    public function __construct(
        private string $csrfToken,
        private array $pending,
        private array $holders,
        private array $errors,
        private array $typed,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
<h2 class="h5 mb-3">En attente d'approbation</h2>
{{pending}}
<h2 class="h5 mt-5 mb-3">Porteurs de l'établissement</h2>
{{holders}}
{{modal}}
HTML, [
            'header'  => new PageHeaderView('Comptes de l\'établissement', 'Approuvez ou refusez les nouveaux porteurs, suspendez ou réactivez les autres.'),
            'pending' => new TableView(
                ['Nom', 'Nom d\'utilisateur', 'E-mail', 'Décision'],
                array_map(fn(array $a) => new PendingAccountRowView($a, $this->csrfToken, $this->errors[$a['id']] ?? null, $this->typed[$a['id']] ?? ''), $this->pending),
                'Comptes en attente d\'approbation',
                'Aucun compte en attente.',
            ),
            'holders' => new TableView(
                ['Nom', 'Nom d\'utilisateur', 'E-mail', 'État', 'Action'],
                array_map(fn(array $a) => new HolderRowView($a, $this->csrfToken), $this->holders),
                'Porteurs de l\'établissement',
                'Aucun porteur actif.',
            ),
            'modal'   => new ConfirmModalView(),
        ]);
    }
}
