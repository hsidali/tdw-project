<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The admin creates the manager and ministry accounts, gives each institution its single manager, and manages every account but the superadmin's. */
final class AdminAccountsTest extends TestCase
{
    /** Seeded: admin 1, holder 2 and manager 3 of institution 1 (ESI), ministry 4, superadmin 5 (devteam). Institution 2 (USTHB) has no manager. */
    private const ADMIN = 1;
    private const HOLDER = 2;
    private const MANAGER = 3;
    private const SUPERADMIN = 5;
    private const ESI = 1;
    private const USTHB = 2;
    private const LIST = 'index.php?controller=account&action=index';
    private const LOGIN = ['controller' => 'auth', 'action' => 'login'];

    /** The hash of « secret123 », computed once: hashing is slow on purpose. */
    private static ?string $secretHash = null;

    private function actAsAdmin(): void
    {
        $this->actingAs(self::ADMIN, 'admin', 'admin');
    }

    private function route(string $action, ?int $id = null, array $more = []): array
    {
        return ['controller' => 'account', 'action' => $action] + ($id === null ? [] : ['id' => (string) $id]) + $more;
    }

    /** What the creation form sends. */
    private function form(array $more = []): array
    {
        return $more + [
            'role' => 'manager', 'institution_id' => (string) self::USTHB, 'username' => 'gest.usthb', 'email' => 'Gestion@USTHB.dz',
            'full_name' => 'Yacine Belkacem', 'password' => 'motdepasse1',
        ];
    }

    private function row(string $sql): array|false
    {
        return $this->db->query($sql)->fetch();
    }

    private function account(int $id): array
    {
        return $this->row("SELECT * FROM `account` WHERE `id` = $id");
    }

    private function insertAccount(array $values): int
    {
        $values += ['email' => $values['username'] . '@example.dz', 'password_hash' => self::$secretHash ??= password_hash('secret123', PASSWORD_DEFAULT),
            'full_name' => 'Nom ' . $values['username'], 'role' => 'holder', 'institution_id' => self::ESI, 'status' => 'active'];
        $this->db->prepare(
            'INSERT INTO `account` (`' . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    /** The latest audit entry: who acted, what, on what, and the values decoded. */
    private function lastAudit(): array
    {
        $row = $this->row('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1');
        foreach (['old_values', 'new_values'] as $key) {
            $row[$key] = $row[$key] === null ? null : json_decode($row[$key], true);
        }
        return $row;
    }

    private function auditCount(): int
    {
        return $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`')['n'];
    }

    // ---------------------------------------------------------------
    // Creating accounts
    // ---------------------------------------------------------------

    public function test_the_admin_creates_a_manager_who_can_log_in_and_run_the_institution(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(200, $this->get($this->route('new')));

        $this->assertRedirect(self::LIST, $this->post($this->route('new'), $this->form()));

        $created = $this->row("SELECT * FROM `account` WHERE `username` = 'gest.usthb'");
        $this->assertSame(['manager', self::USTHB, 'active', 'gestion@usthb.dz'], [$created['role'], $created['institution_id'], $created['status'], $created['email']]);
        $audit = $this->lastAudit();
        $this->assertSame(['create', 'account', $created['id'], self::ADMIN], [$audit['action'], $audit['entity_type'], $audit['entity_id'], $audit['account_id']]);
        $this->assertTrue(!str_contains(json_encode($audit['new_values']), 'motdepasse1'), 'Le mot de passe n\'est jamais dans le journal.');

        $this->session = [];
        $this->assertRedirect('index.php', $this->post(self::LOGIN, ['username' => 'gest.usthb', 'password' => 'motdepasse1']));
        $this->assertStatus(200, $this->get(['controller' => 'manager', 'action' => 'accounts']));
    }

    public function test_the_admin_creates_a_ministry_account_which_has_no_institution(): void
    {
        $this->actAsAdmin();

        $this->assertStatus(302, $this->post($this->route('new'), $this->form(['role' => 'ministry', 'username' => 'dgrsdt'])));

        $created = $this->row("SELECT * FROM `account` WHERE `username` = 'dgrsdt'");
        $this->assertSame(['ministry', null, 'active'], [$created['role'], $created['institution_id'], $created['status']]);
    }

    public function test_a_creation_form_with_mistakes_comes_back_with_its_errors_and_creates_nothing(): void
    {
        $this->actAsAdmin();
        $before = $this->auditCount();
        $mistakes = [
            'role' => ['', 'holder', 'admin', 'superadmin'], 'institution_id' => ['', '999'], 'username' => ['', 'a b', 'user'],
            'email' => ['x', 'user@tdw.local'], 'full_name' => [''], 'password' => ['court'],
        ];
        foreach ($mistakes as $field => $values) {
            foreach ($values as $value) {
                $response = $this->post($this->route('new'), $this->form([$field => $value]));
                $this->assertStatus(422, $response);
                $this->assertSee("id=\"$field-error\"", $response);
                $this->assertDontSee('motdepasse1', $response);
            }
        }
        $this->assertSee('value="Yacine Belkacem"', $this->post($this->route('new'), $this->form(['email' => 'x'])));
        $this->assertSame($before, $this->auditCount());
    }

    // ---------------------------------------------------------------
    // One manager per institution
    // ---------------------------------------------------------------

    public function test_a_second_manager_is_refused_until_the_current_one_is_gone(): void
    {
        $this->actAsAdmin();
        $form = $this->form(['institution_id' => (string) self::ESI]);

        $refused = $this->post($this->route('new'), $form);

        $this->assertStatus(422, $refused);
        $this->assertSee('id="institution_id-error"', $refused);
        $this->assertSee('Samira Haddad', $refused);
        $this->assertSame(false, $this->row("SELECT * FROM `account` WHERE `username` = 'gest.usthb'"));

        // A suspended manager still holds the place.
        $this->db->exec("UPDATE `account` SET `status` = 'suspended' WHERE `id` = " . self::MANAGER);
        $this->assertStatus(422, $this->post($this->route('new'), $form));

        $this->assertStatus(302, $this->post($this->route('delete', self::MANAGER)));
        $this->assertStatus(302, $this->post($this->route('new'), $form));
    }

    public function test_the_database_itself_refuses_two_managers_in_one_institution(): void
    {
        try {
            $this->insertAccount(['username' => 'intrus', 'role' => 'manager', 'institution_id' => self::ESI]);
        } catch (\PDOException) {
            return;
        }
        $this->assertTrue(false, 'Deux gestionnaires dans un établissement.');
    }

    // ---------------------------------------------------------------
    // The list
    // ---------------------------------------------------------------

    /** The usernames of the list, in order. */
    private function listed(array $filters = [], string $action = 'index'): array
    {
        $response = $this->get($this->route($action, null, $filters));
        $this->assertStatus(200, $response);
        preg_match_all('#<tr><td>[^<]*</td><td>([^<]+)</td>#', $response->body, $found);
        return $found[1];
    }

    public function test_the_admin_lists_every_account_and_filters_them(): void
    {
        $this->insertAccount(['username' => 'lydia', 'full_name' => 'Lydia Aït Saïd', 'institution_id' => self::USTHB, 'status' => 'suspended']);
        $this->insertAccount(['username' => 'parti', 'deleted_at' => '2026-12-01 09:00:00']);
        $this->actAsAdmin();

        $this->assertSame(['user', 'ministry', 'lydia', 'admin', 'manager'], $this->listed());
        $this->assertSame(['lydia'], $this->listed(['status' => 'suspended']));
        $this->assertSame(['manager'], $this->listed(['role' => 'manager']));
        $this->assertSame(['user', 'manager'], $this->listed(['institution' => '1']));
        $this->assertSame(['user'], $this->listed(['institution' => '1', 'role' => 'holder']));
        // The search ignores case and accents, and looks at the name, the username and the e-mail.
        foreach (['ait said', 'LYDIA', 'lydia@example'] as $q) {
            $this->assertSame(['lydia'], $this->listed(['q' => $q]), $q);
        }
        $this->assertSame([], $this->listed(['q' => '%']));
        $this->assertSame(['lydia'], $this->listed(['status' => 'suspended'], 'results'));
    }

    public function test_the_list_is_paginated_and_the_page_links_keep_the_filters(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $this->insertAccount(['username' => "porteur$i", 'institution_id' => self::USTHB]);
        }
        $this->actAsAdmin();

        $first = $this->get($this->route('index', null, ['institution' => '2']));

        $this->assertSee('11 comptes', $first);
        $this->assertSee('institution=2&amp;page=2', $first);
        $this->assertSame(1, count($this->listed(['institution' => '2', 'page' => '2'])));
    }

    public function test_the_admin_never_sees_the_superadmin(): void
    {
        $this->actAsAdmin();

        $this->assertDontSee('devteam', $this->get($this->route('index')));
        $this->assertDontSee('Superadministrateur', $this->get($this->route('index')));
        $this->assertSame([], $this->listed(['q' => 'devteam']));
        $this->assertTrue(!in_array('devteam', $this->listed(['role' => 'superadmin']), true), 'Le filtre ne montre pas le superadmin.');

        $before = $this->auditCount();
        $unknown = $this->post($this->route('suspend', 999));
        foreach (['suspend', 'activate', 'delete', 'assign'] as $action) {
            $response = $this->post($this->route($action, self::SUPERADMIN), ['institution_id' => '2']);
            $this->assertStatus(404, $response);
            $this->assertSame($unknown->body, $response->body, 'Comme un compte qui n\'existe pas.');
        }
        $this->assertStatus(404, $this->get($this->route('assign', self::SUPERADMIN)));
        $this->assertSame(['active', null], [$this->account(self::SUPERADMIN)['status'], $this->account(self::SUPERADMIN)['deleted_at']]);
        $this->assertSame($before, $this->auditCount());

        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        $this->assertSame(['devteam'], $this->listed(['role' => 'superadmin']));
    }

    public function test_the_history_of_a_project_does_not_name_the_superadmin(): void
    {
        $this->db->exec("INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `archived_at`) VALUES (2, 1, 'Projet rouvert', 'national', 1, '2026-11-01 10:00:00')");
        $project = (string) $this->db->lastInsertId();
        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        $this->assertStatus(302, $this->post(['controller' => 'project', 'action' => 'unarchive', 'id' => $project]));

        $this->actAsAdmin();
        $page = $this->get(['controller' => 'project', 'action' => 'show', 'id' => $project]);

        $this->assertDontSee($this->account(self::SUPERADMIN)['full_name'], $page);
        $this->assertSee('par Administration de la plateforme', $page);
    }

    public function test_only_the_admin_roles_open_the_pages(): void
    {
        foreach ([[self::HOLDER, 'user', 'holder', 1], [self::MANAGER, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null]] as [$id, $username, $role, $institution]) {
            $this->actingAs($id, $username, $role, $institution);
            foreach (['index', 'results', 'new'] as $action) {
                $this->assertStatus(403, $this->get($this->route($action)));
            }
            foreach (['suspend', 'activate', 'delete', 'assign'] as $action) {
                $this->assertStatus(403, $this->post($this->route($action, self::HOLDER)));
            }
            $this->assertDontSee('controller=account', $this->get());
        }
        $this->actAsAdmin();
        $this->assertSee('href="index.php?controller=account&amp;action=index"', $this->get());
    }

    // ---------------------------------------------------------------
    // Activate, suspend, delete
    // ---------------------------------------------------------------

    public function test_the_admin_suspends_and_reactivates_an_account_of_any_role(): void
    {
        foreach ([self::HOLDER => 'user', self::MANAGER => 'manager', 4 => 'ministry'] as $id => $username) {
            $this->actAsAdmin();
            $this->assertRedirect(self::LIST, $this->post($this->route('suspend', $id)));
            $this->assertSame('suspended', $this->account($id)['status']);
            $audit = $this->lastAudit();
            $this->assertSame(['suspend', $id, ['status' => 'active'], ['status' => 'suspended']], [$audit['action'], $audit['entity_id'], $audit['old_values'], $audit['new_values']]);
            $this->session = [];
            $this->assertSee('Votre compte est suspendu.', $this->post(self::LOGIN, ['username' => $username, 'password' => $username]));

            $this->actAsAdmin();
            $this->assertStatus(409, $this->post($this->route('suspend', $id)));
            $this->assertRedirect(self::LIST, $this->post($this->route('activate', $id)));
            $this->assertSame(['active', 'reactivate'], [$this->account($id)['status'], $this->lastAudit()['action']]);
            $this->assertStatus(409, $this->post($this->route('activate', $id)));
        }
    }

    public function test_the_admin_activates_an_account_that_waits_or_was_rejected(): void
    {
        $this->actAsAdmin();
        foreach (['pending_email' => null, 'pending_manager' => null, 'rejected' => 'Doublon'] as $status => $reason) {
            $id = $this->insertAccount(['username' => "u_$status", 'status' => $status, 'rejection_reason' => $reason]);

            $this->assertStatus(302, $this->post($this->route('activate', $id)));

            $account = $this->account($id);
            $this->assertSame(['active', null, self::ADMIN], [$account['status'], $account['rejection_reason'], $account['approved_by']]);
            $audit = $this->lastAudit();
            $this->assertSame(['activate', $id, $status, 'active'], [$audit['action'], $audit['entity_id'], $audit['old_values']['status'], $audit['new_values']['status']]);
            $this->assertSame($reason, $audit['old_values']['rejection_reason'] ?? null);
        }
    }

    public function test_a_deleted_account_can_no_longer_log_in_and_leaves_the_list(): void
    {
        $id = $this->insertAccount(['username' => 'depart']);
        $this->actAsAdmin();
        $this->assertSee('action=delete&amp;id=' . $id, $this->get($this->route('index')));

        $this->assertRedirect(self::LIST, $this->post($this->route('delete', $id)));

        $account = $this->account($id);
        $this->assertSame([$this->clock->now()->format('Y-m-d H:i:s'), self::ADMIN], [$account['deleted_at'], $account['deleted_by']]);
        $audit = $this->lastAudit();
        $this->assertSame(['soft_delete', 'account', $id, 'depart', null], [$audit['action'], $audit['entity_type'], $audit['entity_id'], $audit['old_values']['username'], $audit['new_values']]);
        $this->assertTrue(!isset($audit['old_values']['password_hash']), 'Jamais de mot de passe dans le journal.');
        $this->assertTrue(!in_array('depart', $this->listed(), true), 'Le compte a quitté la liste.');
        $this->assertStatus(404, $this->post($this->route('activate', $id)));
        $this->session = [];
        $this->assertSee('incorrect', $this->post(self::LOGIN, ['username' => 'depart', 'password' => 'secret123']));
    }

    public function test_a_holder_with_active_work_is_not_deleted(): void
    {
        $project = ['holder_id' => self::HOLDER, 'institution_id' => 1, 'title' => 'P', 'scope' => 'national', 'project_type_id' => 1];
        $this->insert('project', $project);
        $this->insert('project', $project);
        $this->insert('intention', ['holder_id' => self::HOLDER, 'institution_id' => 1, 'title' => 'I', 'idea' => 'x']);
        $this->actAsAdmin();

        $refused = $this->post($this->route('delete', self::HOLDER));

        $this->assertStatus(409, $refused);
        $this->assertSee('2 projets actifs, 1 intention active', $refused);
        $this->assertSame(null, $this->account(self::HOLDER)['deleted_at']);

        $this->db->exec("UPDATE `project` SET `archived_at` = '2026-12-01 10:00:00'");
        $this->db->exec("UPDATE `intention` SET `archived_at` = '2026-12-01 10:00:00'");
        $this->assertStatus(302, $this->post($this->route('delete', self::HOLDER)));
    }

    public function test_a_project_whose_holder_was_deleted_stays_archived_and_the_table_no_longer_names_them(): void
    {
        $project = $this->insert('project', ['holder_id' => self::HOLDER, 'institution_id' => 1, 'title' => 'Projet resté', 'scope' => 'national', 'project_type_id' => 1, 'archived_at' => '2026-12-01 10:00:00']);
        $this->actAsAdmin();
        $table = ['controller' => 'table', 'action' => 'results', 'archived' => '1'];
        $this->assertSee('Amine Benali', $this->get($table));
        $this->post($this->route('delete', self::HOLDER));

        $this->assertStatus(409, $this->post(['controller' => 'project', 'action' => 'unarchive', 'id' => (string) $project]));
        $this->assertSee('Projet resté', $this->get($table));
        $this->assertDontSee('Amine Benali', $this->get($table));
        $this->assertDontSee('Projet resté', $this->get($table + ['q' => 'Benali']));
    }

    public function test_the_admin_does_not_act_on_their_own_account(): void
    {
        $this->actAsAdmin();
        foreach (['suspend', 'activate', 'delete'] as $action) {
            $this->assertStatus(403, $this->post($this->route($action, self::ADMIN)));
        }
        $this->assertDontSee('action=delete&amp;id=1"', $this->get($this->route('index')));
        $this->assertSame(['active', null], [$this->account(self::ADMIN)['status'], $this->account(self::ADMIN)['deleted_at']]);
    }

    public function test_the_confirmation_link_of_a_deleted_account_does_nothing(): void
    {
        $this->post(['controller' => 'auth', 'action' => 'signup'], [
            'username' => 'nouveau', 'email' => 'nouveau@example.dz', 'full_name' => 'Nouveau', 'password' => 'motdepasse1', 'institution_id' => '3',
        ]);
        preg_match('/token=([0-9a-f]+)/', $this->mailer->sent[0]['body'], $token);
        $id = $this->row("SELECT `id` FROM `account` WHERE `username` = 'nouveau'")['id'];
        $this->actAsAdmin();
        $this->post($this->route('delete', $id));

        $this->session = [];
        $this->get(['controller' => 'auth', 'action' => 'confirm', 'token' => $token[1]]);

        $this->assertSame('pending_email', $this->account($id)['status']);
    }

    // ---------------------------------------------------------------
    // Moving a manager
    // ---------------------------------------------------------------

    public function test_a_manager_is_moved_to_a_free_institution_and_works_there_at_once(): void
    {
        $managerSession = [];
        $this->actingAs(self::MANAGER, 'manager', 'manager', self::ESI);
        $this->assertStatus(200, $this->get(['controller' => 'manager', 'action' => 'accounts']));
        $managerSession = $this->session;
        $this->insertAccount(['username' => 'attente_usthb', 'institution_id' => self::USTHB, 'status' => 'pending_manager']);
        $this->insertAccount(['username' => 'attente_esi', 'status' => 'pending_manager']);

        $this->session = [];
        $this->actAsAdmin();
        $this->assertSee('Samira Haddad', $this->get($this->route('assign', self::MANAGER)));
        $this->assertRedirect(self::LIST, $this->post($this->route('assign', self::MANAGER), ['institution_id' => (string) self::USTHB]));

        $audit = $this->lastAudit();
        $this->assertSame(['update', 'account', self::MANAGER], [$audit['action'], $audit['entity_type'], $audit['entity_id']]);
        $this->assertSame([['institution_id' => self::ESI], ['institution_id' => self::USTHB]], [$audit['old_values'], $audit['new_values']]);
        // The session opened before the move follows it.
        $this->session = $managerSession;
        $page = $this->get(['controller' => 'manager', 'action' => 'accounts']);
        $this->assertSee('attente_usthb', $page);
        $this->assertDontSee('attente_esi', $page);

        // ESI is free now.
        $this->session = [];
        $this->actAsAdmin();
        $this->assertStatus(302, $this->post($this->route('new'), $this->form(['institution_id' => (string) self::ESI])));
    }

    public function test_a_manager_is_not_moved_to_an_institution_that_has_one(): void
    {
        $other = $this->insertAccount(['username' => 'gest2', 'role' => 'manager', 'institution_id' => self::USTHB]);
        $this->actAsAdmin();

        $refused = $this->post($this->route('assign', $other), ['institution_id' => (string) self::ESI]);

        $this->assertStatus(422, $refused);
        $this->assertSee('Samira Haddad', $refused);
        $this->assertSame(self::USTHB, $this->account($other)['institution_id']);
        foreach (['', '999', 'x'] as $institution) {
            $this->assertStatus(422, $this->post($this->route('assign', $other), ['institution_id' => $institution]));
        }
        // Saving their own institution again changes nothing.
        $before = $this->auditCount();
        $this->assertStatus(302, $this->post($this->route('assign', $other), ['institution_id' => (string) self::USTHB]));
        $this->assertSame($before, $this->auditCount());
        // Only a manager is assigned to an institution.
        $this->assertStatus(404, $this->get($this->route('assign', self::HOLDER)));
        $this->assertStatus(404, $this->post($this->route('assign', self::HOLDER), ['institution_id' => (string) self::USTHB]));
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }
}
