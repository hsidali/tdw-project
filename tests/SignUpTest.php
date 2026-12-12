<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A visitor signs up as a holder, confirms the email address, and the unconfirmed accounts disappear after 24 hours. */
final class SignUpTest extends TestCase
{
    private const SIGNUP = ['controller' => 'auth', 'action' => 'signup'];
    private const LOGIN = ['controller' => 'auth', 'action' => 'login'];

    /** Institution 1 (ESI) asks its manager to validate new accounts; institution 3 (ENP) does not. */
    private const MANAGER_MODE = 1;
    private const AUTO_MODE = 3;

    // ---------------------------------------------------------------
    // The form
    // ---------------------------------------------------------------

    public function test_the_form_lists_the_institutions_from_the_database(): void
    {
        $response = $this->get(self::SIGNUP);

        $this->assertStatus(200, $response);
        $this->assertSee('name="username"', $response);
        $this->assertSee('name="email"', $response);
        $this->assertSee('name="full_name"', $response);
        $this->assertSee('name="password"', $response);
        $this->assertSee('<option value="1">ESI', $response);
        $this->assertSee('<option value="3">ENP', $response);
    }

    public function test_the_login_page_and_the_menu_lead_to_the_form(): void
    {
        $link = 'href="index.php?controller=auth&amp;action=signup"';

        $this->assertSee($link, $this->get(self::LOGIN));
        $this->assertSee($link, $this->get());
    }

    public function test_a_logged_in_account_is_sent_home_instead_of_the_form(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);

        $this->assertRedirect('index.php', $this->get(self::SIGNUP));
    }

    // ---------------------------------------------------------------
    // Signing up
    // ---------------------------------------------------------------

    public function test_a_valid_sign_up_creates_a_pending_email_holder_and_sends_one_email(): void
    {
        $this->clock->set('2026-12-01 10:00:00');

        $response = $this->post(self::SIGNUP, $this->form());

        $this->assertRedirect('index.php?controller=auth&action=login', $response);
        $this->assertSee('nouveau@example.dz', $this->get(self::LOGIN)); // the flash says where the email went
        $account = $this->accountNamed('nouveau');
        $this->assertSame('holder', $account['role']);
        $this->assertSame('pending_email', $account['status']);
        $this->assertSame(self::MANAGER_MODE, $account['institution_id']);
        $this->assertSame('Nadir Kaci', $account['full_name']);
        $this->assertSame('2026-12-01 10:00:00', $account['created_at']);
        $this->assertTrue(password_verify('motdepasse1', $account['password_hash']), 'Mot de passe haché.');
        $this->assertSame(1, count($this->mailer->sent));
        $this->assertSame('nouveau@example.dz', $this->mailer->sent[0]['to']);
    }

    public function test_the_role_cannot_be_chosen_by_the_visitor(): void
    {
        $this->post(self::SIGNUP, $this->form(['role' => 'admin', 'status' => 'active', 'institution_id' => (string) self::AUTO_MODE]));

        $account = $this->accountNamed('nouveau');
        $this->assertSame('holder', $account['role']);
        $this->assertSame('pending_email', $account['status']);
    }

    public function test_the_token_is_random_and_only_its_hash_is_stored(): void
    {
        $this->post(self::SIGNUP, $this->form());
        $this->post(self::SIGNUP, $this->form(['username' => 'second', 'email' => 'second@example.dz']));

        $first = $this->tokenInEmail(0);
        $second = $this->tokenInEmail(1);
        $this->assertTrue($first !== $second, 'Deux inscriptions, deux jetons différents.');
        $this->assertSame(64, strlen($first), 'Jeton de 32 octets en hexadécimal.');
        $row = $this->db->query('SELECT * FROM `email_verification` WHERE `account_id` = ' . $this->accountNamed('nouveau')['id'])->fetch();
        $this->assertSame(hash('sha256', $first), $row['token_hash']);
        $stored = json_encode($this->db->query('SELECT * FROM `email_verification`')->fetchAll());
        $this->assertTrue(!str_contains($stored, $first), 'Le jeton en clair est stocké.');
    }

    public function test_the_token_expires_24_hours_after_the_sign_up(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $this->post(self::SIGNUP, $this->form());

        $expiresAt = $this->db->query('SELECT `expires_at` FROM `email_verification`')->fetchColumn();

        $this->assertSame('2026-12-02 10:00:00', $expiresAt);
    }

    public function test_refused_fields_are_shown_with_their_errors_and_what_was_typed_is_kept(): void
    {
        $response = $this->post(self::SIGNUP, $this->form([
            'username'       => 'user',               // taken by the seeded holder
            'email'          => 'MANAGER@tdw.local',  // taken, whatever the case
            'password'       => 'court',              // too short
            'institution_id' => '99999',              // unknown
        ]));

        $this->assertStatus(422, $response);
        $this->assertSee('Ce nom d&#039;utilisateur est déjà pris.', $response);
        $this->assertSee('Cette adresse e-mail est déjà utilisée.', $response);
        $this->assertSee('Le mot de passe doit contenir au moins 8 caractères.', $response);
        $this->assertSee('Choisissez votre établissement.', $response);
        $this->assertSee('value="user"', $response);
        $this->assertSee('value="MANAGER@tdw.local"', $response);
        $this->assertSee('value="Nadir Kaci"', $response);
        $this->assertDontSee('court', $response);
        $this->assertSame(0, count($this->mailer->sent));
        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `account` WHERE `email` LIKE 'manager@%' AND `role` = 'holder'")->fetchColumn());
    }

    public function test_an_invalid_email_and_missing_fields_are_refused(): void
    {
        $response = $this->post(self::SIGNUP, ['username' => '', 'email' => 'pas-un-email', 'full_name' => '', 'password' => '', 'institution_id' => '']);

        $this->assertStatus(422, $response);
        $this->assertSee('Le nom d&#039;utilisateur est obligatoire.', $response);
        $this->assertSee('Adresse e-mail invalide.', $response);
        $this->assertSee('Le nom complet est obligatoire.', $response);
        $this->assertSee('Le mot de passe doit contenir au moins 8 caractères.', $response);
        $this->assertSee('Choisissez votre établissement.', $response);
        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `account` WHERE `status` = 'pending_email'")->fetchColumn());
    }

    public function test_a_logically_deleted_institution_cannot_be_chosen(): void
    {
        $this->db->exec("UPDATE `institution` SET `deleted_at` = '2026-11-01 00:00:00' WHERE `id` = " . self::MANAGER_MODE);

        $response = $this->post(self::SIGNUP, $this->form());

        $this->assertStatus(422, $response);
        $this->assertSee('Choisissez votre établissement.', $response);
        $this->assertDontSee('<option value="1">', $response);
    }

    // ---------------------------------------------------------------
    // Confirming the email address
    // ---------------------------------------------------------------

    public function test_confirming_in_a_manager_mode_institution_leaves_the_account_waiting_for_the_manager(): void
    {
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::MANAGER_MODE]));
        $this->clock->set('2026-12-01 12:00:00');

        $response = $this->get($this->confirmationQuery());

        $this->assertStatus(200, $response);
        $this->assertSee('attend la validation du gestionnaire', $response);
        $account = $this->accountNamed('nouveau');
        $this->assertSame('pending_manager', $account['status']);
        $this->assertSame('2026-12-01 12:00:00', $account['email_verified_at']);
        $this->assertSee('attend la validation du gestionnaire', $this->post(self::LOGIN, ['username' => 'nouveau', 'password' => 'motdepasse1']));
        $this->assertTrue(!isset($this->session['account']), 'Connecté sans validation.');
    }

    public function test_confirming_in_an_auto_institution_activates_the_account_and_the_holder_can_log_in(): void
    {
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::AUTO_MODE]));

        $response = $this->get($this->confirmationQuery());

        $this->assertStatus(200, $response);
        $this->assertSee('Votre compte est actif', $response);
        $this->assertSame('active', $this->accountNamed('nouveau')['status']);
        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => 'nouveau', 'password' => 'motdepasse1']));
        $this->assertSame('holder', $this->session['account']['role'] ?? null);
    }

    public function test_a_link_works_only_once(): void
    {
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::AUTO_MODE]));
        $query = $this->confirmationQuery();
        $this->get($query);
        $this->db->exec("UPDATE `account` SET `status` = 'suspended' WHERE `username` = 'nouveau'");

        $response = $this->get($query);

        $this->assertStatus(400, $response);
        $this->assertSee('Ce lien a déjà été utilisé.', $response);
        $this->assertSame('suspended', $this->accountNamed('nouveau')['status'], 'Le second clic ne doit rien changer.');
    }

    public function test_a_link_older_than_24_hours_is_refused_and_changes_nothing(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::AUTO_MODE]));
        $query = $this->confirmationQuery();
        $this->clock->set('2026-12-02 10:00:01');

        $response = $this->get($query);

        $this->assertStatus(400, $response);
        $this->assertSee('Ce lien a expiré.', $response);
        $this->assertSame('pending_email', $this->accountNamed('nouveau')['status']);
    }

    public function test_a_link_is_still_valid_at_exactly_24_hours(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::AUTO_MODE]));
        $query = $this->confirmationQuery();
        $this->clock->set('2026-12-02 10:00:00');

        $this->assertStatus(200, $this->get($query));
        $this->assertSame('active', $this->accountNamed('nouveau')['status']);
    }

    public function test_an_unknown_or_missing_token_is_refused(): void
    {
        $unknown = $this->get(['controller' => 'auth', 'action' => 'confirm', 'token' => str_repeat('a', 64)]);
        $missing = $this->get(['controller' => 'auth', 'action' => 'confirm']);

        foreach ([$unknown, $missing] as $response) {
            $this->assertStatus(400, $response);
            $this->assertSee('Ce lien n&#039;est pas valide.', $response);
        }
    }

    // ---------------------------------------------------------------
    // Cleaning up unconfirmed accounts
    // ---------------------------------------------------------------

    public function test_a_sign_up_request_deletes_accounts_unconfirmed_for_more_than_24_hours(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $stale = $this->insertAccount('stale', 'stale@example.dz', 'pending_email', '2026-11-30 09:59:59');
        $edge = $this->insertAccount('edge', 'edge@example.dz', 'pending_email', '2026-11-30 10:00:00');
        $fresh = $this->insertAccount('fresh', 'fresh@example.dz', 'pending_email', '2026-11-30 11:00:00');
        $waiting = $this->insertAccount('waiting', 'waiting@example.dz', 'pending_manager', '2026-10-01 10:00:00');
        $active = $this->insertAccount('longago', 'longago@example.dz', 'active', '2026-10-01 10:00:00');

        $this->get(self::SIGNUP);

        $this->assertSame(false, $this->accountExists($stale), 'Compte non confirmé de 24 h 01 min.');
        $this->assertSame(true, $this->accountExists($edge), 'Exactement 24 h : conservé.');
        $this->assertSame(true, $this->accountExists($fresh));
        $this->assertSame(true, $this->accountExists($waiting), 'Un compte confirmé n\'est jamais supprimé.');
        $this->assertSame(true, $this->accountExists($active));
    }

    public function test_every_sign_up_submission_also_cleans_up(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $stale = $this->insertAccount('stale', 'stale@example.dz', 'pending_email', '2026-11-29 10:00:00');

        $this->post(self::SIGNUP, $this->form(['username' => '']));

        $this->assertSame(false, $this->accountExists($stale));
    }

    public function test_other_pages_do_not_clean_up(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $stale = $this->insertAccount('stale', 'stale@example.dz', 'pending_email', '2026-11-29 10:00:00');

        $this->get();
        $this->get(self::LOGIN);

        $this->assertSame(true, $this->accountExists($stale));
    }

    public function test_each_deleted_account_is_written_to_the_audit_log(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $stale = $this->insertAccount('stale', 'stale@example.dz', 'pending_email', '2026-11-29 10:00:00');
        $other = $this->insertAccount('stale2', 'stale2@example.dz', 'pending_email', '2026-11-28 10:00:00');

        $this->get(self::SIGNUP);

        $entries = $this->db->query("SELECT * FROM `audit_log` WHERE `action` = 'delete_unconfirmed' ORDER BY `entity_id`")->fetchAll();
        $this->assertSame(2, count($entries));
        $this->assertSame([$stale, $other], array_map(fn($e) => (int) $e['entity_id'], $entries));
        $this->assertSame('account', $entries[0]['entity_type']);
        $this->assertSame('2026-12-01 10:00:00', $entries[0]['created_at']);
        $this->assertSame('stale', json_decode($entries[0]['old_values'], true)['username']);
    }

    public function test_the_email_of_a_cleaned_up_account_can_sign_up_again(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $this->post(self::SIGNUP, $this->form());
        $this->clock->set('2026-12-02 10:00:01');

        $again = $this->post(self::SIGNUP, $this->form());

        $this->assertRedirect('index.php?controller=auth&action=login', $again);
        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `account` WHERE `email` = 'nouveau@example.dz'")->fetchColumn());
        $this->assertSame(1, (int) $this->db->query('SELECT COUNT(*) FROM `email_verification`')->fetchColumn(), 'L\'ancien jeton a disparu avec le compte.');
        $this->assertSame(2, count($this->mailer->sent));
        // The first email's link no longer works; the second one does.
        $this->assertSee('Ce lien n&#039;est pas valide.', $this->get($this->confirmationQuery(0)));
        $this->assertStatus(200, $this->get($this->confirmationQuery(1)));
    }

    // ---------------------------------------------------------------
    // Audit log
    // ---------------------------------------------------------------

    public function test_the_sign_up_and_the_confirmation_are_audit_logged_without_secrets(): void
    {
        $this->clock->set('2026-12-01 10:00:00');
        $this->post(self::SIGNUP, $this->form(['institution_id' => (string) self::AUTO_MODE]));
        $id = $this->accountNamed('nouveau')['id'];
        $token = $this->tokenInEmail(0);
        $this->clock->set('2026-12-01 11:00:00');
        $this->get($this->confirmationQuery());

        $entries = $this->db->query("SELECT * FROM `audit_log` WHERE `entity_type` = 'account' AND `entity_id` = $id ORDER BY `id`")->fetchAll();

        $this->assertSame(['create', 'confirm_email'], array_column($entries, 'action'));
        $this->assertSame(['status' => 'active'], json_decode($entries[1]['new_values'], true));
        $this->assertSame('2026-12-01 11:00:00', $entries[1]['created_at']);
        $logged = json_encode($entries);
        $this->assertTrue(!str_contains($logged, 'motdepasse1') && !str_contains($logged, $token) && !str_contains($logged, 'password_hash'), 'Secret dans le journal.');
    }

    // ---------------------------------------------------------------

    /** A complete, valid sign-up form; $overrides replaces fields. */
    private function form(array $overrides = []): array
    {
        return $overrides + [
            'username'       => 'nouveau',
            'email'          => 'nouveau@example.dz',
            'full_name'      => 'Nadir Kaci',
            'password'       => 'motdepasse1',
            'institution_id' => (string) self::MANAGER_MODE,
        ];
    }

    /** The query of the confirmation link in the nth email, as the browser would send it. */
    private function confirmationQuery(int $emailIndex = 0): array
    {
        if (!preg_match('~https?://\S+\?(\S+)~', $this->mailer->sent[$emailIndex]['body'], $m)) {
            throw new \Tests\Support\AssertionFailed('Aucun lien dans l\'e-mail.');
        }
        parse_str($m[1], $query);
        return $query;
    }

    private function tokenInEmail(int $emailIndex): string
    {
        return $this->confirmationQuery($emailIndex)['token'];
    }

    private function accountNamed(string $username): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `account` WHERE `username` = ?');
        $stmt->execute([$username]);
        $row = $stmt->fetch();
        $this->assertTrue($row !== false, "Compte « $username » introuvable.");
        $row['id'] = (int) $row['id'];
        $row['institution_id'] = $row['institution_id'] === null ? null : (int) $row['institution_id'];
        return $row;
    }

    private function insertAccount(string $username, string $email, string $status, string $createdAt): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`, `created_at`)
             VALUES (?, ?, 'x', ?, 'holder', 1, ?, ?)"
        );
        $stmt->execute([$username, $email, $username, $status, $createdAt]);
        return (int) $this->db->lastInsertId();
    }

    private function accountExists(int $id): bool
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM `account` WHERE `id` = $id")->fetchColumn() === 1;
    }
}
