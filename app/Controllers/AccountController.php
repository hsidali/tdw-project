<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Models\AccountFilters;
use App\Models\AccountTable;
use App\Models\Institution;
use App\Views\Components\Card\NarrowCardView;
use App\Views\Pages\AccountFormView;
use App\Views\Pages\AccountResultsView;
use App\Views\Pages\AccountsView;
use App\Views\Pages\ErrorView;
use App\Views\Pages\ManagerAssignView;

/**
 * The admin's work on the accounts: creating those of the managers and the
 * ministry, giving each institution its manager, and activating, suspending
 * or deleting any account. An account the policy hides (the superadmin's,
 * for the admin) answers like one that does not exist.
 */
final class AccountController extends Controller
{
    public function index(): Response
    {
        return $this->listPage();
    }

    /** The list alone, asked by Ajax when a filter or a page changes. */
    public function results(): Response
    {
        return $this->fragment($this->resultsView());
    }

    /** GET: the form of a new manager or ministry account. POST: checks it and creates the account. */
    public function new(): Response
    {
        if ($this->request->method === 'GET') {
            return $this->form([], []);
        }
        $typed = [];
        foreach (['role', 'institution_id', 'username', 'email', 'full_name'] as $field) {
            $typed[$field] = trim($this->request->input($field, ''));
        }
        $errors = (new Account($this->app->db()))->createByAdmin(
            $typed + ['password' => $this->request->input('password', '')], $this->app->clock()->now(), $this->auditLog(),
        );
        if ($errors !== []) {
            return $this->form($typed, $errors, 422);
        }
        return $this->done('Compte créé : ' . $typed['username'] . '. Transmettez son mot de passe à son titulaire, qui pourra le changer dans son profil.');
    }

    /** GET: the institution of a manager, to change. POST: moves the manager there. */
    public function assign(): Response
    {
        $target = $this->target();
        if ($target instanceof Response) {
            return $target;
        }
        if (!$this->can('account.assign', $target)) {
            return $this->notFound();
        }
        if ($this->request->method === 'GET') {
            return $this->assignForm($target, (string) $target['institution_id'], null);
        }
        $typed = $this->request->input('institution_id', '');
        $error = (new Account($this->app->db()))->assign($target['id'], ctype_digit($typed) ? (int) $typed : 0, $this->auditLog());
        return $error === null ? $this->done('Établissement enregistré pour ' . $target['full_name'] . '.') : $this->assignForm($target, $typed, $error);
    }

    public function activate(): Response
    {
        return $this->changeStatus(
            fn(Account $accounts, int $id) => $accounts->activate($id, $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog()),
            'Compte activé : ',
        );
    }

    public function suspend(): Response
    {
        return $this->changeStatus(fn(Account $accounts, int $id) => $accounts->suspend($id, $this->auditLog()), 'Compte suspendu : ');
    }

    /** Deletes an account logically. Refused while its holder has active work: the list comes back saying so. */
    public function delete(): Response
    {
        $target = $this->target();
        if ($target instanceof Response) {
            return $target;
        }
        $refusal = (new Account($this->app->db()))->remove($target['id'], $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog());
        if ($refusal !== null) {
            return $this->listPage('Suppression refusée : « ' . $target['username'] . ' ». ' . $refusal . ' Vous pouvez suspendre le compte.');
        }
        return $this->done('Compte supprimé : ' . $target['username'] . '.');
    }

    // ---------------------------------------------------------------

    /**
     * Runs one action on the account named by ?id=, then 409 when it is not in a status the action starts from.
     *
     * @param callable(Account, int): bool $action
     */
    private function changeStatus(callable $action, string $done): Response
    {
        $target = $this->target();
        if ($target instanceof Response) {
            return $target;
        }
        if (!$action(new Account($this->app->db()), $target['id'])) {
            return $this->page('Erreur 409', new ErrorView(409, 'Ce compte n\'est plus dans l\'état attendu : il a peut-être déjà été traité.'), 409);
        }
        return $this->done($done . $target['username'] . '.');
    }

    /** The account named by ?id=; the 404 page when this reader sees no such account, the 403 page when it is their own. */
    private function target(): array|Response
    {
        $target = (new Account($this->app->db()))->find($this->recordId());
        if ($target === null || !$this->can('account.see', $target)) {
            return $this->notFound();
        }
        return $this->can('account.administer', $target) ? $target : $this->forbidden();
    }

    /** @return array<string, string> the roles whose accounts this reader sees, with their names */
    private function visibleRoles(): array
    {
        return array_filter(Account::ROLE_LABELS, fn(string $role) => $this->can('account.see', ['role' => $role]), ARRAY_FILTER_USE_KEY);
    }

    private function filters(): AccountFilters
    {
        return AccountFilters::fromQuery($this->request->query, $this->visibleRoles());
    }

    private function listPage(?string $refusal = null): Response
    {
        $view = new AccountsView($this->visibleRoles(), (new Institution($this->app->db()))->options(), $this->filters(), $this->resultsView(), $refusal);
        return $this->page('Comptes', $view, $refusal === null ? 200 : 409);
    }

    private function resultsView(): AccountResultsView
    {
        $filters = $this->filters();
        return new AccountResultsView(
            Csrf::token($this->request->session),
            (new AccountTable($this->app->db()))->search(array_keys($this->visibleRoles()), $filters, $this->pageNumber()),
            $filters, $this->can(...),
        );
    }

    /** @param array<string, string> $typed */
    private function form(array $typed, array $errors, int $status = 200): Response
    {
        $view = new AccountFormView(Csrf::token($this->request->session), (new Institution($this->app->db()))->options(), $typed, $errors);
        return $this->page('Créer un compte', new NarrowCardView($view), $status);
    }

    private function assignForm(array $manager, string $typed, ?string $error): Response
    {
        $view = new ManagerAssignView(Csrf::token($this->request->session), $manager, (new Institution($this->app->db()))->options(), $typed, $error);
        return $this->page('Établissement du gestionnaire', new NarrowCardView($view), $error === null ? 200 : 422);
    }

    private function done(string $message): Response
    {
        $this->request->session->flash($message);
        return $this->redirect(Url::to('account', 'index'));
    }

    private function notFound(): Response
    {
        return $this->page('Erreur 404', new ErrorView(404, 'Ce compte n\'existe pas.'), 404);
    }
}
