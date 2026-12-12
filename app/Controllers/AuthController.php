<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Views\LoginView;
use App\Views\NarrowCardView;

final class AuthController extends Controller
{
    /** Same message for an unknown username and a wrong password. */
    private const WRONG_CREDENTIALS = 'Nom d\'utilisateur ou mot de passe incorrect.';

    /** GET: the login form. POST: checks the credentials and logs in. */
    public function login(): Response
    {
        if ($this->request->method === 'POST') {
            return $this->attempt();
        }
        return $this->form('', null);
    }

    /** Ends the session and goes back to the home page. */
    public function logout(): Response
    {
        $account = $this->request->account();
        $this->auditLog()->record('logout', 'account', $account['id']);
        $this->request->session->clear();
        $this->request->session->regenerateId();
        return $this->redirect(Url::to('home'));
    }

    private function attempt(): Response
    {
        $username = trim($this->request->input('username', ''));
        $password = $this->request->input('password', '');
        $accounts = new Account($this->app->db());

        $account = $accounts->findByCredentials($username, $password);
        if ($account === null) {
            $this->auditLog()->record('login_failed', 'account', $accounts->idOfUsername($username), null,
                ['username' => $username, 'reason' => 'wrong_credentials']);
            return $this->form($username, self::WRONG_CREDENTIALS);
        }

        // Only reached with the right password, so telling why the account
        // can't log in reveals nothing to someone guessing.
        if ($account['status'] !== 'active') {
            $this->auditLog()->record('login_failed', 'account', $account['id'], null,
                ['username' => $username, 'reason' => $account['status']]);
            return $this->form($username, self::refusal($account));
        }

        $this->request->session->regenerateId();
        $this->request->session->remove(Csrf::FIELD); // a new CSRF token for the new login
        $this->request->session->set('account', [
            'id'             => $account['id'],
            'username'       => $account['username'],
            'role'           => $account['role'],
            'institution_id' => $account['institution_id'],
        ]);
        $accounts->recordLogin($account['id'], $this->app->clock()->now());
        $this->auditLog()->record('login', 'account', $account['id']);
        return $this->redirect(Url::to('home'));
    }

    private function form(string $username, ?string $error): Response
    {
        return $this->page('Connexion', new NarrowCardView(new LoginView(Csrf::token($this->request->session), $username, $error)));
    }

    /** Why an account that is not active can't log in. */
    private static function refusal(array $account): string
    {
        return match ($account['status']) {
            'pending_email'   => 'Votre compte n\'est pas encore actif : confirmez d\'abord votre adresse e-mail avec le lien reçu.',
            'pending_manager' => 'Votre compte attend la validation du gestionnaire de votre établissement.',
            'rejected'        => 'Votre inscription a été refusée. Motif : ' . ($account['rejection_reason'] ?? 'non précisé') . '.',
            'suspended'       => 'Votre compte est suspendu. Contactez le gestionnaire de votre établissement.',
            default           => self::WRONG_CREDENTIALS,
        };
    }
}
