<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A manager sets the validation mode of their institution and approves, rejects, suspends and reactivates its holders. */
final class ManagerAccountsTest extends TestCase
{
    private const SETTINGS = ['controller' => 'manager', 'action' => 'settings'];
    private const ACCOUNTS = ['controller' => 'manager', 'action' => 'accounts'];
    private const APPROVE = ['controller' => 'manager', 'action' => 'approve'];
    private const REJECT = ['controller' => 'manager', 'action' => 'reject'];
    private const SUSPEND = ['controller' => 'manager', 'action' => 'suspend'];
    private const REACTIVATE = ['controller' => 'manager', 'action' => 'reactivate'];
    private const LOGIN = ['controller' => 'auth', 'action' => 'login'];

    /** Seeded: manager 3 runs institution 1 (ESI), whose validation mode is 'manager'. */
    private const MANAGER = 3;
    private const OTHER_INSTITUTION = 2;

    private function actAsManager(): void
    {
        $this->actingAs(self::MANAGER, 'manager', 'manager', 1);
    }

    // ---------------------------------------------------------------
    // Access
    // ---------------------------------------------------------------

    public function test_only_a_manager_reaches_the_pages(): void
    {
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::ACCOUNTS));

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertStatus(403, $this->get(self::ACCOUNTS));
        $this->assertStatus(403, $this->get(self::SETTINGS));

        $this->actingAs(1, 'admin', 'admin');
        $this->assertStatus(403, $this->get(self::ACCOUNTS));
    }

    public function test_the_menu_shows_the_pages_to_a_manager_only(): void
    {
        $this->actAsManager();
        $this->assertSee('controller=manager&amp;action=accounts', $this->get());
        $this->assertSee('controller=manager&amp;action=settings', $this->get());

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertDontSee('controller=manager', $this->get());
    }

    public function test_actions_need_a_post(): void
    {
        $this->actAsManager();
        $id = $this->insertHolder('attente', 1, 'pending_manager');

        $this->assertStatus(405, $this->get(self::APPROVE + ['id' => (string) $id]));
        $this->assertSame('pending_manager', $this->statusOf($id));
    }

    // ---------------------------------------------------------------
    // Validation mode
    // ---------------------------------------------------------------

    public function test_the_settings_page_shows_the_current_mode(): void
    {
        $this->actAsManager();

        $response = $this->get(self::SETTINGS);

        $this->assertStatus(200, $response);
        $this->assertSee('<option value="manager" selected>', $response);
    }

    public function test_the_manager_switches_the_mode_and_it_is_audit_logged(): void
    {
        $this->actAsManager();
        $this->clock->set('2026-12-07 10:00:00');

        $response = $this->post(self::SETTINGS, ['validation_mode' => 'auto']);

        $this->assertRedirect('index.php?controller=manager&action=settings', $response);
        $this->assertSame('auto', $this->modeOf(1));
        $this->assertSee('<option value="auto" selected>', $this->get(self::SETTINGS));

        $entry = $this->lastAuditEntry();
        $this->assertSame('update', $entry['action']);
        $this->assertSame('institution', $entry['entity_type']);
        $this->assertSame(1, $entry['entity_id']);
        $this->assertSame(self::MANAGER, $entry['account_id']);
        $this->assertSame(['validation_mode' => 'manager'], json_decode($entry['old_values'], true));
        $this->assertSame(['validation_mode' => 'auto'], json_decode($entry['new_values'], true));
    }

    public function test_an_unknown_mode_is_refused(): void
    {
        $this->actAsManager();

        $response = $this->post(self::SETTINGS, ['validation_mode' => 'whatever']);

        $this->assertStatus(422, $response);
        $this->assertSame('manager', $this->modeOf(1));
    }

    public function test_saving_the_same_mode_writes_nothing(): void
    {
        $this->actAsManager();
        $before = $this->auditCount();

        $this->post(self::SETTINGS, ['validation_mode' => 'manager']);

        $this->assertSame($before, $this->auditCount(), 'Entrées du journal.');
    }

    public function test_a_new_mode_applies_only_to_accounts_confirmed_afterwards(): void
    {
        $waiting = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();

        $this->post(self::SETTINGS, ['validation_mode' => 'auto']);

        $this->assertSame('pending_manager', $this->statusOf($waiting), 'Un compte déjà en attente ne change pas.');
    }

    // ---------------------------------------------------------------
    // The list
    // ---------------------------------------------------------------

    public function test_the_manager_sees_the_pending_accounts_of_their_institution_only(): void
    {
        $this->insertHolder('chez_nous', 1, 'pending_manager');
        $this->insertHolder('chez_eux', self::OTHER_INSTITUTION, 'pending_manager');
        $this->insertHolder('pas_confirme', 1, 'pending_email');
        $this->actAsManager();

        $response = $this->get(self::ACCOUNTS);

        $this->assertStatus(200, $response);
        $this->assertSee('chez_nous', $response);
        $this->assertDontSee('chez_eux', $response);
        $this->assertDontSee('pas_confirme', $response);
    }

    // ---------------------------------------------------------------
    // Approve and reject
    // ---------------------------------------------------------------

    public function test_approving_activates_the_account_and_is_audit_logged(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();
        $this->clock->set('2026-12-07 11:00:00');

        $response = $this->post(self::APPROVE + ['id' => (string) $id]);

        $this->assertRedirect('index.php?controller=manager&action=accounts', $response);
        $this->assertSame('active', $this->statusOf($id));
        $row = $this->row($id);
        $this->assertSame((string) self::MANAGER, (string) $row['approved_by']);
        $this->assertSame('2026-12-07 11:00:00', $row['approved_at']);

        $entry = $this->lastAuditEntry();
        $this->assertSame('approve', $entry['action']);
        $this->assertSame($id, $entry['entity_id']);
        $this->assertSame(self::MANAGER, $entry['account_id']);
        $this->assertSame(['status' => 'pending_manager'], json_decode($entry['old_values'], true));
        $this->assertSame(['status' => 'active'], json_decode($entry['new_values'], true));
    }

    public function test_an_approved_holder_can_log_in(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();
        $this->post(self::APPROVE + ['id' => (string) $id]);

        $this->session = [];
        $response = $this->post(self::LOGIN, ['username' => 'attente', 'password' => 'secret123']);

        $this->assertRedirect('index.php', $response);
    }

    public function test_rejecting_with_a_reason_records_it_and_is_audit_logged(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();

        $response = $this->post(self::REJECT + ['id' => (string) $id], ['reason' => 'Vous n\'êtes pas enseignant à l\'ESI']);

        $this->assertRedirect('index.php?controller=manager&action=accounts', $response);
        $this->assertSame('rejected', $this->statusOf($id));
        $this->assertSame('Vous n\'êtes pas enseignant à l\'ESI', $this->row($id)['rejection_reason']);

        $entry = $this->lastAuditEntry();
        $this->assertSame('reject', $entry['action']);
        $this->assertSame($id, $entry['entity_id']);
        $this->assertSame(['status' => 'rejected', 'rejection_reason' => 'Vous n\'êtes pas enseignant à l\'ESI'], json_decode($entry['new_values'], true));
    }

    public function test_a_rejected_holder_sees_the_reason_at_login(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();
        $this->post(self::REJECT + ['id' => (string) $id], ['reason' => 'Doublon']);

        $this->session = [];
        $this->assertSee('Motif : Doublon', $this->post(self::LOGIN, ['username' => 'attente', 'password' => 'secret123']));
    }

    public function test_rejecting_without_a_reason_is_refused_and_changes_nothing(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();
        $before = $this->auditCount();

        foreach (['', '   '] as $reason) {
            $response = $this->post(self::REJECT + ['id' => (string) $id], ['reason' => $reason]);

            $this->assertStatus(422, $response);
            $this->assertSee('Le motif du refus est obligatoire.', $response);
            $this->assertSame('pending_manager', $this->statusOf($id));
        }
        $this->assertSame($before, $this->auditCount(), 'Entrées du journal.');
    }

    public function test_a_reason_over_500_characters_is_refused(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();

        $response = $this->post(self::REJECT + ['id' => (string) $id], ['reason' => str_repeat('x', 501)]);

        $this->assertStatus(422, $response);
        $this->assertSame('pending_manager', $this->statusOf($id));
    }

    public function test_only_a_pending_account_can_be_approved_or_rejected(): void
    {
        $this->actAsManager();
        $before = $this->auditCount();

        foreach (['active', 'rejected', 'suspended', 'pending_email'] as $status) {
            $id = $this->insertHolder("u_$status", 1, $status);
            $this->assertStatus(409, $this->post(self::APPROVE + ['id' => (string) $id]));
            $this->assertStatus(409, $this->post(self::REJECT + ['id' => (string) $id], ['reason' => 'x']));
            $this->assertSame($status, $this->statusOf($id));
        }
        $this->assertSame($before, $this->auditCount(), 'Entrées du journal.');
    }

    // ---------------------------------------------------------------
    // Another institution
    // ---------------------------------------------------------------

    public function test_a_manager_is_refused_every_action_on_another_institutions_account(): void
    {
        $pending = $this->insertHolder('chez_eux', self::OTHER_INSTITUTION, 'pending_manager');
        $active = $this->insertHolder('actif_chez_eux', self::OTHER_INSTITUTION, 'active');
        $suspended = $this->insertHolder('suspendu_chez_eux', self::OTHER_INSTITUTION, 'suspended');
        $this->actAsManager();
        $before = $this->auditCount();

        $this->assertStatus(403, $this->post(self::APPROVE + ['id' => (string) $pending]));
        $this->assertStatus(403, $this->post(self::REJECT + ['id' => (string) $pending], ['reason' => 'non']));
        $this->assertStatus(403, $this->post(self::SUSPEND + ['id' => (string) $active]));
        $this->assertStatus(403, $this->post(self::REACTIVATE + ['id' => (string) $suspended]));

        $this->assertSame('pending_manager', $this->statusOf($pending));
        $this->assertSame('active', $this->statusOf($active));
        $this->assertSame('suspended', $this->statusOf($suspended));
        $this->assertSame($before, $this->auditCount(), 'Entrées du journal.');
    }

    public function test_a_manager_cannot_act_on_a_non_holder_or_an_unknown_account(): void
    {
        $this->actAsManager();

        $this->assertStatus(403, $this->post(self::SUSPEND + ['id' => (string) self::MANAGER])); // themself
        $this->assertStatus(404, $this->post(self::SUSPEND + ['id' => (string) 99999]));
        $this->assertSame('active', $this->statusOf(self::MANAGER));
    }

    // ---------------------------------------------------------------
    // Suspend and reactivate
    // ---------------------------------------------------------------

    public function test_suspending_a_holder_is_audit_logged_and_they_can_no_longer_log_in(): void
    {
        $this->actAsManager();

        $response = $this->post(self::SUSPEND + ['id' => (string) 2]); // the seeded holder 'user' of ESI

        $this->assertRedirect('index.php?controller=manager&action=accounts', $response);
        $this->assertSame('suspended', $this->statusOf(2));
        $entry = $this->lastAuditEntry();
        $this->assertSame('suspend', $entry['action']);
        $this->assertSame(2, $entry['entity_id']);
        $this->assertSame(['status' => 'active'], json_decode($entry['old_values'], true));
        $this->assertSame(['status' => 'suspended'], json_decode($entry['new_values'], true));

        $this->session = [];
        $login = $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']);
        $this->assertStatus(200, $login);
        $this->assertSee('Votre compte est suspendu.', $login);
    }

    public function test_reactivating_a_suspended_holder_lets_them_log_in_again(): void
    {
        $this->actAsManager();
        $this->post(self::SUSPEND + ['id' => (string) 2]);

        $response = $this->post(self::REACTIVATE + ['id' => (string) 2]);

        $this->assertRedirect('index.php?controller=manager&action=accounts', $response);
        $this->assertSame('active', $this->statusOf(2));
        $this->assertSame('reactivate', $this->lastAuditEntry()['action']);

        $this->session = [];
        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => 'user', 'password' => 'user']));
    }

    public function test_only_an_active_holder_can_be_suspended_and_only_a_suspended_one_reactivated(): void
    {
        $pending = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();

        $this->assertStatus(409, $this->post(self::SUSPEND + ['id' => (string) $pending]));
        $this->assertStatus(409, $this->post(self::REACTIVATE + ['id' => (string) 2]));
        $this->assertSame('pending_manager', $this->statusOf($pending));
        $this->assertSame('active', $this->statusOf(2));
    }

    public function test_the_list_offers_suspend_for_active_holders_and_reactivate_for_suspended_ones(): void
    {
        $suspended = $this->insertHolder('mis_de_cote', 1, 'suspended');
        $this->actAsManager();

        $response = $this->get(self::ACCOUNTS);

        $this->assertSee('action=suspend&amp;id=2', $response);
        $this->assertSee("action=reactivate&amp;id=$suspended", $response);
        $this->assertDontSee("action=suspend&amp;id=$suspended", $response);
    }

    public function test_a_holder_suspended_while_logged_in_loses_their_session(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertStatus(200, $this->get(['controller' => 'profile', 'action' => 'edit']));
        $this->db->exec("UPDATE `account` SET `status` = 'suspended' WHERE `id` = 2");

        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(['controller' => 'profile', 'action' => 'edit']));
    }

    public function test_rejecting_a_non_pending_account_without_a_reason_is_a_conflict(): void
    {
        $this->actAsManager();

        $this->assertStatus(409, $this->post(self::REJECT + ['id' => '2'], ['reason' => '']));
    }

    public function test_an_action_without_a_csrf_token_is_refused(): void
    {
        $id = $this->insertHolder('attente', 1, 'pending_manager');
        $this->actAsManager();

        $this->assertStatus(403, $this->post(self::APPROVE + ['id' => (string) $id], ['csrf_token' => 'forged']));
        $this->assertSame('pending_manager', $this->statusOf($id));
    }

    // ---------------------------------------------------------------

    private function insertHolder(string $username, int $institutionId, string $status): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`, `created_at`)
             VALUES (?, ?, ?, ?, 'holder', ?, ?, '2026-12-01 09:00:00')"
        );
        $stmt->execute([$username, "$username@example.dz", password_hash('secret123', PASSWORD_DEFAULT), "Nom $username", $institutionId, $status]);
        return (int) $this->db->lastInsertId();
    }

    private function row(int $id): array
    {
        return $this->db->query("SELECT * FROM `account` WHERE `id` = $id")->fetch();
    }

    private function statusOf(int $id): string
    {
        return $this->row($id)['status'];
    }

    private function modeOf(int $institutionId): string
    {
        return $this->db->query("SELECT `validation_mode` FROM `institution` WHERE `id` = $institutionId")->fetchColumn();
    }

    private function auditCount(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `audit_log`')->fetchColumn();
    }

    private function lastAuditEntry(): array
    {
        $row = $this->db->query('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetch();
        $row['account_id'] = $row['account_id'] === null ? null : (int) $row['account_id'];
        $row['entity_id'] = $row['entity_id'] === null ? null : (int) $row['entity_id'];
        return $row;
    }

    public function test_holder_states_are_shown_as_labelled_pills(): void
    {
        $this->insertHolder('mis_de_cote', 1, 'suspended');
        $this->actAsManager();

        $response = $this->get(self::ACCOUNTS);

        $this->assertSee('<span class="status-pill pill-ok">Actif</span>', $response);
        $this->assertSee('<span class="status-pill pill-bad">Suspendu</span>', $response);
    }
}
