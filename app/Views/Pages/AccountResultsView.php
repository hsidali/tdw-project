<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\Account;
use App\Models\AccountFilters;
use App\Views\Components\Form\CsrfFieldView;
use App\Views\Components\Table\PagedTableView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\StatusPillView;
use Closure;
use DateTimeImmutable;

/** The results of the list of accounts, with the actions on each one. */
final class AccountResultsView extends View
{
    /**
     * @param array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int} $found from AccountTable::search()
     * @param Closure(string, array): bool $can whether the reader may do something (an ability of the policy) to an account
     */
    public function __construct(private string $csrfToken, private array $found, private AccountFilters $filters, private Closure $can)
    {
    }

    public function render(): string
    {
        return (new PagedTableView(
            [
                'Nom' => fn(array $a) => $a['full_name'],
                'Nom d\'utilisateur' => fn(array $a) => $a['username'],
                'Rôle' => fn(array $a) => Account::roleLabel($a['role']),
                'Établissement' => fn(array $a) => $a['institution'] ?? '—',
                'État' => fn(array $a) => new StatusPillView($a['status']),
                'Actions' => fn(array $a) => ($this->can)('account.administer', $a) ? new ElementView('div', $this->actions($a), 'd-flex gap-2') : 'Votre compte',
                // Last, because the end of the table is out of sight on most screens.
                'E-mail' => fn(array $a) => $a['email'],
                'Dernière connexion' => fn(array $a) => $a['last_login_at'] === null ? '—'
                    : new ElementView('span', (new DateTimeImmutable($a['last_login_at']))->format('d/m/Y'), 'text-nowrap'),
            ],
            $this->found, ['compte', 'comptes'], 'Comptes', 'Aucun compte ne correspond.',
            fn(int $page) => Url::to('account', 'index', $this->filters->toQuery() + ['page' => $page]),
        ))->render();
    }

    /** @return View[] */
    private function actions(array $account): array
    {
        $name = $account['full_name'];
        return [
            ...(($this->can)('account.assign', $account) ? [new ButtonLinkView(Url::to('account', 'assign', ['id' => $account['id']]), 'Établissement', 'btn btn-sm btn-outline-primary')] : []),
            $account['status'] === 'active'
                ? $this->button('suspend', $account, 'Suspendre', 'btn btn-sm btn-outline-secondary', "Suspendre le compte de $name ? Cette personne ne pourra plus se connecter.")
                : $this->button('activate', $account, 'Activer', 'btn btn-sm btn-success', "Activer le compte de $name ? Cette personne pourra se connecter."),
            $this->button('delete', $account, 'Supprimer', 'btn btn-sm btn-outline-danger', "Supprimer le compte de $name ? Il ne sera plus visible nulle part."),
        ];
    }

    private function button(string $action, array $account, string $label, string $class, string $confirm): View
    {
        return new PostButtonView(Url::to('account', $action, ['id' => $account['id']]), new CsrfFieldView($this->csrfToken), $label, $class, $confirm);
    }
}
