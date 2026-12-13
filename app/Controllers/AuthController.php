<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Response;
use App\Core\Url;
use App\Models\Account;
use App\Models\Institution;
use App\Views\Pages\EmailConfirmationView;
use App\Views\Pages\LoginView;
use App\Views\Components\Card\NarrowCardView;
use App\Views\Pages\SignUpView;
use PDOException;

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

    /**
     * GET: the sign-up form. POST: creates the holder account and emails the
     * confirmation link. Accounts left unconfirmed for over 24 hours are
     * deleted first, on every request here, so their email can be used again.
     */
    public function signup(): Response
    {
        if ($this->request->account() !== null) {
            return $this->redirect(Url::to('home'));
        }
        $accounts = new Account($this->app->db());
        $accounts->deleteUnconfirmed($this->app->clock()->now(), $this->auditLog());

        if ($this->request->method === 'GET') {
            return $this->signupForm([], []);
        }

        $values = [
            'username'       => trim($this->request->input('username', '')),
            'email'          => trim($this->request->input('email', '')),
            'full_name'      => trim($this->request->input('full_name', '')),
            'institution_id' => trim($this->request->input('institution_id', '')),
        ];
        $password = $this->request->input('password', '');
        $errors = $accounts->validateSignUp($values['username'], $values['email'], $values['full_name'], $password, $values['institution_id']);

        if ($errors === []) {
            try {
                $accounts->registerHolder(
                    $values['username'], $values['email'], $values['full_name'], $password, (int) $values['institution_id'],
                    $this->app->clock()->now(), $this->auditLog(),
                    fn(string $token) => $this->sendConfirmationEmail($values['email'], $values['full_name'], $token),
                );
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
                // A username or email taken since the check: show it as a field error.
                $errors = $accounts->validateSignUp($values['username'], $values['email'], $values['full_name'], $password, $values['institution_id']);
                if ($errors === []) { // some other constraint failed: nothing was saved, so don't claim success
                    throw $e;
                }
            }
        }
        if ($errors !== []) {
            return $this->signupForm($values, $errors);
        }

        $this->request->session->flash('Compte créé. Un e-mail de confirmation a été envoyé à ' . strtolower($values['email'])
            . ' : cliquez sur le lien qu\'il contient dans les 24 heures.');
        return $this->redirect(Url::to('auth', 'login'));
    }

    /** The link of the confirmation email: GET with the token in the query string. */
    public function confirm(): Response
    {
        $result = (new Account($this->app->db()))->confirmEmail(
            $this->request->query('token', ''), $this->app->clock()->now(), $this->auditLog()
        );

        if (isset($result['error'])) {
            $message = match ($result['error']) {
                'used'    => 'Ce lien a déjà été utilisé.',
                'expired' => 'Ce lien a expiré. Inscrivez-vous de nouveau avec la même adresse e-mail.',
                default   => 'Ce lien n\'est pas valide.',
            };
            return $this->page('Lien refusé',
                new NarrowCardView(new EmailConfirmationView('error', $message, 'S\'inscrire', Url::to('auth', 'signup'))), 400);
        }

        $view = $result['status'] === 'active'
            ? new EmailConfirmationView('success', 'Adresse confirmée. Votre compte est actif : vous pouvez vous connecter.', 'Se connecter', Url::to('auth', 'login'))
            : new EmailConfirmationView('success', 'Adresse confirmée. Votre compte attend la validation du gestionnaire de votre établissement : vous pourrez vous connecter dès qu\'il l\'aura approuvé.', 'Retour à l\'accueil', Url::to('home'));
        return $this->page('Adresse confirmée', new NarrowCardView($view));
    }

    /** @param array<string, string> $values what was typed  @param array<string, string> $errors by field name */
    private function signupForm(array $values, array $errors): Response
    {
        $institutions = [];
        foreach ((new Institution($this->app->db()))->selectable() as $institution) {
            $institutions[$institution['id']] = $institution['acronym'] . ' — ' . $institution['name'];
        }
        $view = new SignUpView(Csrf::token($this->request->session), $institutions, $values, $errors);
        return $this->page('Inscription', new NarrowCardView($view), $errors === [] ? 200 : 422);
    }

    private function sendConfirmationEmail(string $to, string $fullName, string $token): void
    {
        $link = rtrim((string) $this->app->config('base_url', 'http://localhost/TDW-Project/'), '/') . '/'
            . Url::to('auth', 'confirm', ['token' => $token]);
        $this->app->mailer()->send(
            strtolower($to),
            'Confirmez votre adresse e-mail',
            "Bonjour $fullName,\n\nPour confirmer votre adresse e-mail et terminer votre inscription, ouvrez ce lien (valable 24 heures) :\n\n$link\n\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez ce message.\n"
        );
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
