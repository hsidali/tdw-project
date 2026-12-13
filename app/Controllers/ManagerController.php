<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Models\Institution;
use App\Models\Project;
use App\Models\Setting;
use App\Views\Pages\ErrorView;
use App\Views\Pages\FollowUpView;
use App\Views\Pages\ManagerAccountsView;
use App\Views\Pages\ManagerSettingsView;
use App\Views\Components\Card\NarrowCardView;

/**
 * A manager's work on their own institution: the validation mode of new
 * holders, and the holders themselves (approve, reject, suspend, reactivate),
 * and the list of projects that need follow-up.
 * Every page needs the 'institution.manage' ability; every action on an
 * account also asks the policy 'account.moderate' for that very account.
 */
final class ManagerController extends Controller
{
    private const MODES = ['auto', 'manager'];

    /** GET: the validation mode form. POST: saves the mode. */
    public function settings(): Response
    {
        $institutions = new Institution($this->app->db());
        $institutionId = $this->request->account()['institution_id'];
        $institution = $institutions->find($institutionId);
        if ($institution === null) {
            return $this->forbidden();
        }

        if ($this->request->method === 'GET') {
            return $this->settingsForm($institution['validation_mode'], $institution['acronym'], null);
        }

        $mode = $this->request->input('validation_mode', '');
        if (!in_array($mode, self::MODES, true)) {
            return $this->settingsForm($institution['validation_mode'], $institution['acronym'], 'Choisissez un mode de validation.');
        }
        $changed = $institutions->setValidationMode($institutionId, $mode, $this->auditLog());
        $this->request->session->flash($changed ? 'Mode de validation enregistré.' : 'Aucune modification.');
        return $this->redirect(Url::to('manager', 'settings'));
    }

    /** The holders of the institution: those waiting for approval, then the active and suspended ones. */
    public function accounts(): Response
    {
        return $this->accountsPage();
    }

    public function approve(): Response
    {
        return $this->moderate(
            fn(Account $accounts, int $id) => $accounts->approve($id, $this->request->account()['id'], $this->app->clock()->now(), $this->auditLog()),
            'Compte approuvé : le porteur peut se connecter.',
        );
    }

    public function reject(): Response
    {
        $reason = trim($this->request->input('reason', ''));
        $error = Account::rejectionReasonError($reason);
        if ($error !== null) {
            // Another institution's account is refused before its form is discussed.
            $target = $this->target();
            if ($target instanceof Response) {
                return $target;
            }
            if (($target['status'] ?? '') !== 'pending_manager') {
                return $this->conflict();
            }
            return $this->accountsPage([$target['id'] => $error], [$target['id'] => $reason], 422);
        }
        return $this->moderate(
            fn(Account $accounts, int $id) => $accounts->reject($id, $reason, $this->auditLog()),
            'Compte refusé : le porteur verra le motif en essayant de se connecter.',
        );
    }

    public function suspend(): Response
    {
        return $this->moderate(
            fn(Account $accounts, int $id) => $accounts->suspend($id, $this->auditLog()),
            'Compte suspendu.',
        );
    }

    public function reactivate(): Response
    {
        return $this->moderate(
            fn(Account $accounts, int $id) => $accounts->reactivate($id, $this->auditLog()),
            'Compte réactivé.',
        );
    }

    /**
     * Runs one action on the account named by ?id= (see target()), then 409
     * when it is not in the status the action starts from.
     *
     * @param callable(Account, int): bool $action
     */
    private function moderate(callable $action, string $done): Response
    {
        $target = $this->target();
        if ($target instanceof Response) {
            return $target;
        }
        if (!$action(new Account($this->app->db()), $target['id'])) {
            return $this->conflict();
        }
        $this->request->session->flash($done);
        return $this->redirect(Url::to('manager', 'accounts'));
    }

    /** The institution's projects that need a nudge (see Project::needingFollowUp), with the thresholds read from the settings. */
    public function followup(): Response
    {
        $settings = new Setting($this->app->db());
        $quietDays = max(0, (int) $settings->get('followup_quiet_days', '60'));
        $pendingMonths = max(0, (int) $settings->get('followup_pending_months', '6'));
        $projects = (new Project($this->app->db()))->needingFollowUp(
            (int) $this->request->account()['institution_id'], $this->app->clock()->now(), $quietDays, $pendingMonths,
        );
        return $this->page('À relancer', new FollowUpView($projects, $quietDays, $pendingMonths));
    }

    private function conflict(): Response
    {
        return $this->page('Erreur 409', new ErrorView(409, 'Ce compte n\'est plus dans l\'état attendu : il a peut-être déjà été traité.'), 409);
    }

    /** The account named by ?id=, or the 404 / 403 response when it does not exist / is not this manager's to moderate. */
    private function target(): array|Response
    {
        $target = (new Account($this->app->db()))->find($this->targetId());
        if ($target === null) {
            return $this->page('Erreur 404', new ErrorView(404, 'Ce compte n\'existe pas.'), 404);
        }
        return $this->can('account.moderate', $target) ? $target : $this->forbidden();
    }
    private function targetId(): int
    {
        $id = $this->request->query('id', '');
        return ctype_digit($id) ? (int) $id : 0;
    }

    /**
     * @param array<int, string> $errors Rejection reason errors by account id.
     * @param array<int, string> $typed  Reasons typed, by account id, to show again.
     */
    private function accountsPage(array $errors = [], array $typed = [], int $status = 200): Response
    {
        $institutionId = $this->request->account()['institution_id'];
        $accounts = new Account($this->app->db());
        $view = new ManagerAccountsView(
            Csrf::token($this->request->session),
            $accounts->pendingOf($institutionId),
            $accounts->activeAndSuspendedOf($institutionId),
            $errors,
            $typed,
        );
        return $this->page('Comptes de l\'établissement', $view, $status);
    }

    private function settingsForm(string $mode, string $acronym, ?string $error): Response
    {
        $view = new ManagerSettingsView(Csrf::token($this->request->session), $acronym, $mode, $error);
        return $this->page('Mon établissement', new NarrowCardView($view), $error === null ? 200 : 422);
    }
}
