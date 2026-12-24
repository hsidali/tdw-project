<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class LoginTest extends TestCase
{
    private const LOGIN = ['controller' => 'auth', 'action' => 'login'];
    private const LOGOUT = ['controller' => 'auth', 'action' => 'logout'];
    private const WRONG = 'Nom d&#039;utilisateur ou mot de passe incorrect.';

    public function test_each_seeded_role_logs_in_with_its_documented_credentials(): void
    {
        foreach (['admin' => 'admin', 'user' => 'holder', 'manager' => 'manager', 'ministry' => 'ministry'] as $username => $role) {
            $this->session = [];

            $response = $this->post(self::LOGIN, ['username' => $username, 'password' => $username]);

            $this->assertRedirect('index.php', $response);
            $this->assertSame($role, $this->session['account']['role'] ?? null, "Rôle de $username.");
            $this->assertSee('Déconnexion', $this->get(['controller' => 'call', 'action' => 'open']));
        }
    }

    public function test_the_seeded_superadmin_logs_in(): void
    {
        // Its real password is private: give it a known one for this test only.
        $this->db->exec("UPDATE `account` SET `password_hash` = '" . password_hash('test-password', PASSWORD_DEFAULT) . "' WHERE `role` = 'superadmin'");
        $username = $this->db->query("SELECT `username` FROM `account` WHERE `role` = 'superadmin'")->fetchColumn();

        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => $username, 'password' => 'test-password']));
        $this->assertSame('superadmin', $this->session['account']['role'] ?? null);
    }

    public function test_the_manager_belongs_to_the_holders_institution(): void
    {
        $this->post(self::LOGIN, ['username' => 'manager', 'password' => 'manager']);
        $managerInstitution = $this->session['account']['institution_id'];
        $this->session = [];
        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

        $this->assertSame($managerInstitution, $this->session['account']['institution_id']);
        $this->assertTrue($managerInstitution !== null, 'Le gestionnaire a un établissement.');
    }

    public function test_login_gives_the_session_a_new_id(): void
    {
        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

        $this->assertSame(1, $this->sessionIdRegenerations, 'Régénérations de l\'ID de session.');
    }

    public function test_login_gives_the_session_a_new_csrf_token(): void
    {
        $before = $this->csrfToken();

        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user', 'csrf_token' => $before]);

        $this->assertTrue($this->csrfToken() !== $before, 'Le jeton CSRF n\'a pas changé.');
    }

    public function test_wrong_password_and_unknown_username_get_the_same_message(): void
    {
        $wrongPassword = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'nope']);
        $unknownUser = $this->post(self::LOGIN, ['username' => 'nobody', 'password' => 'user']);

        foreach ([$wrongPassword, $unknownUser] as $response) {
            $this->assertStatus(200, $response);
            $this->assertSee(self::WRONG, $response);
            $this->assertSee('value="', $response);
        }
        $this->assertSee('value="nobody"', $unknownUser); // the username typed is kept
        $this->assertTrue(!isset($this->session['account']), 'Personne n\'est connecté.');
    }

    public function test_an_account_that_is_not_active_is_refused_with_the_right_password(): void
    {
        $messages = [
            'pending_email'   => 'confirmez d&#039;abord votre adresse e-mail',
            'pending_manager' => 'attend la validation du gestionnaire',
            'suspended'       => 'Votre compte est suspendu',
        ];
        foreach ($messages as $status => $message) {
            $this->db->exec("UPDATE `account` SET `status` = '$status' WHERE `username` = 'user'");

            $response = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

            $this->assertSee($message, $response);
            $this->assertTrue(!isset($this->session['account']), "Compte $status connecté.");
        }
    }

    public function test_a_rejected_account_sees_its_rejection_reason(): void
    {
        $this->db->exec("UPDATE `account` SET `status` = 'rejected', `rejection_reason` = 'Vous n''êtes pas enseignant à l''ESI' WHERE `username` = 'user'");

        $response = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

        $this->assertSee('Vous n&#039;êtes pas enseignant à l&#039;ESI', $response);
        $this->assertTrue(!isset($this->session['account']), 'Compte refusé connecté.');
    }

    public function test_an_inactive_account_with_a_wrong_password_gets_only_the_generic_message(): void
    {
        $this->db->exec("UPDATE `account` SET `status` = 'rejected', `rejection_reason` = 'Motif secret' WHERE `username` = 'user'");

        $response = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'nope']);

        $this->assertSee(self::WRONG, $response);
        $this->assertDontSee('Motif secret', $response);
    }

    public function test_a_logically_deleted_account_cannot_log_in(): void
    {
        $this->db->exec("UPDATE `account` SET `deleted_at` = '2026-11-30 10:00:00' WHERE `username` = 'user'");

        $this->assertSee(self::WRONG, $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']));
    }

    public function test_a_login_is_written_to_the_audit_log(): void
    {
        $this->clock->set('2026-12-05 08:30:00');

        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

        $entry = $this->lastAuditEntry();
        $this->assertSame('login', $entry['action']);
        $this->assertSame(2, $entry['account_id']);
        $this->assertSame('holder', $entry['account_role']);
        $this->assertSame('account', $entry['entity_type']);
        $this->assertSame(2, $entry['entity_id']);
        $this->assertSame('127.0.0.1', $entry['ip']);
        $this->assertSame('2026-12-05 08:30:00', $entry['created_at']);
    }

    public function test_a_failed_login_is_written_to_the_audit_log_without_the_password(): void
    {
        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'secret-guess']);

        $entry = $this->lastAuditEntry();
        $this->assertSame('login_failed', $entry['action']);
        $this->assertSame(null, $entry['account_id']);
        $this->assertSame(2, $entry['entity_id']);
        $this->assertSame(['username' => 'user', 'reason' => 'wrong_credentials'], json_decode($entry['new_values'], true));
        $this->assertTrue(!str_contains((string) $entry['new_values'], 'secret-guess'), 'Mot de passe dans le journal.');
    }

    public function test_a_refused_inactive_account_is_written_to_the_audit_log_with_its_status(): void
    {
        $this->db->exec("UPDATE `account` SET `status` = 'suspended' WHERE `username` = 'user'");

        $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);

        $entry = $this->lastAuditEntry();
        $this->assertSame('login_failed', $entry['action']);
        $this->assertSame(['username' => 'user', 'reason' => 'suspended'], json_decode($entry['new_values'], true));
    }

    public function test_logout_ends_the_session_and_is_written_to_the_audit_log(): void
    {
        $this->post(self::LOGIN, ['username' => 'manager', 'password' => 'manager']);
        $regenerationsAfterLogin = $this->sessionIdRegenerations;

        $this->assertRedirect('index.php', $this->post(self::LOGOUT));

        $this->assertTrue(!isset($this->session['account']), 'Toujours connecté.');
        $this->assertSame($regenerationsAfterLogin + 1, $this->sessionIdRegenerations, 'Nouvel ID après déconnexion.');
        $entry = $this->lastAuditEntry();
        $this->assertSame('logout', $entry['action']);
        $this->assertSame(3, $entry['account_id']);
        $this->assertSame('manager', $entry['account_role']);
    }

    public function test_the_login_page_keeps_no_password_in_the_form(): void
    {
        $response = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'typed-secret']);

        $this->assertDontSee('typed-secret', $response);
    }

    private function lastAuditEntry(): array
    {
        return $this->db->query('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetch();
    }
}
