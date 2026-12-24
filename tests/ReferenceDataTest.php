<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use Tests\Support\TestCase;

/** The admin's screens for the reference tables, the settings and the logos. Regions stand for every table. */
final class ReferenceDataTest extends TestCase
{
    private const ADMIN = 1;
    private const TABLES = ['institution', 'region', 'wilaya', 'country', 'program', 'call', 'type', 'cause'];

    private function actAsAdmin(): void
    {
        $this->actingAs(self::ADMIN, 'admin', 'admin');
    }

    private function route(string $action, string $table, ?int $id = null): array
    {
        return ['controller' => 'reference', 'action' => $action, 'table' => $table] + ($id === null ? [] : ['id' => (string) $id]);
    }

    private function row(string $sql): array|false
    {
        return $this->db->query($sql)->fetch();
    }

    /** The latest audit entry, its JSON decoded. */
    private function lastAudit(): array
    {
        $row = $this->row('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1');
        foreach (['old_values', 'new_values'] as $key) {
            $row[$key] = $row[$key] === null ? null : json_decode($row[$key], true);
        }
        return $row;
    }

    // ---------------------------------------------------------------
    // Create, edit, list
    // ---------------------------------------------------------------

    public function test_the_admin_adds_a_region_and_it_is_listed_and_audited(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(200, $this->get($this->route('new', 'region')));

        $response = $this->post($this->route('new', 'region'), ['code' => 'SUD', 'name' => 'Sud <oasis>']);

        $this->assertRedirect('index.php?controller=reference&action=index&table=region', $response);
        $this->assertSee('Sud &lt;oasis&gt;', $this->get($this->route('index', 'region')));
        $region = $this->row("SELECT * FROM `region` WHERE `code` = 'SUD'");
        $audit = $this->lastAudit();
        $this->assertSame(['create', 'region', $region['id'], self::ADMIN], [$audit['action'], $audit['entity_type'], $audit['entity_id'], $audit['account_id']]);
        $this->assertSame(null, $audit['old_values']);
        $this->assertSame(['code' => 'SUD', 'name' => 'Sud <oasis>'], $audit['new_values']);
    }

    public function test_an_edit_audits_the_old_and_new_values_of_what_changed_only(): void
    {
        $this->actAsAdmin();
        $this->assertSee('value="Est"', $this->get($this->route('edit', 'region', 2)));

        $this->assertStatus(302, $this->post($this->route('edit', 'region', 2), ['code' => 'EST', 'name' => 'Est du pays']));

        $this->assertSame('Est du pays', $this->row('SELECT `name` FROM `region` WHERE `id` = 2')['name']);
        $audit = $this->lastAudit();
        $this->assertSame(['update', 'region', 2], [$audit['action'], $audit['entity_type'], $audit['entity_id']]);
        $this->assertSame([['name' => 'Est'], ['name' => 'Est du pays']], [$audit['old_values'], $audit['new_values']]);
    }

    public function test_saving_a_form_without_a_change_writes_no_audit_entry(): void
    {
        $this->actAsAdmin();
        $before = $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`');

        $this->assertStatus(302, $this->post($this->route('edit', 'region', 2), ['code' => 'EST', 'name' => 'Est']));

        $this->assertSame($before, $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`'));
    }

    public function test_a_form_with_mistakes_comes_back_with_its_errors_and_what_was_typed(): void
    {
        $this->actAsAdmin();

        $empty = $this->post($this->route('new', 'region'), ['code' => '', 'name' => 'Sud']);
        $this->assertStatus(422, $empty);
        $this->assertSee('id="code-error"', $empty);
        $this->assertSee('value="Sud"', $empty);
        $this->assertStatus(422, $this->post($this->route('new', 'region'), ['code' => 'SUD', 'name' => str_repeat('x', 101)]));
        // The code of another region, on creation and on edit.
        $this->assertStatus(422, $this->post($this->route('new', 'region'), ['code' => 'EST', 'name' => 'Double']));
        $this->assertStatus(422, $this->post($this->route('edit', 'region', 1), ['code' => 'EST', 'name' => 'Centre']));

        $this->assertSame(3, $this->row('SELECT COUNT(*) AS `n` FROM `region`')['n']);
    }

    public function test_only_the_admin_roles_open_the_screens(): void
    {
        foreach ([[2, 'user', 'holder', 1], [3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null]] as [$id, $username, $role, $institution]) {
            $this->actingAs($id, $username, $role, $institution);
            $this->assertStatus(403, $this->get($this->route('index', 'region')));
            $this->assertStatus(403, $this->post($this->route('new', 'region'), ['code' => 'SUD', 'name' => 'Sud']));
            $this->assertStatus(403, $this->post($this->route('delete', 'region', 1)));
        }
        $this->actingAs(5, 'devteam', 'superadmin');
        $this->assertStatus(200, $this->get($this->route('index', 'region')));
    }

    public function test_an_unknown_table_or_record_is_a_404(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(404, $this->get($this->route('index', 'account')));
        $this->assertStatus(404, $this->get($this->route('edit', 'region', 999)));
        $this->assertStatus(404, $this->post($this->route('delete', 'region', 999)));
    }

    // ---------------------------------------------------------------
    // Every table
    // ---------------------------------------------------------------

    public function test_every_table_has_its_list_and_its_forms(): void
    {
        $this->actAsAdmin();
        foreach (self::TABLES as $table) {
            $this->assertStatus(200, $this->get($this->route('index', $table)));
            $this->assertStatus(200, $this->get($this->route('new', $table)));
            $edit = $this->get($this->route('edit', $table, 1));
            $this->assertStatus(200, $edit);
            $this->assertDontSee('is-invalid', $edit);
        }
    }

    public function test_saving_the_edit_form_of_any_table_as_it_was_opened_changes_nothing(): void
    {
        $this->actAsAdmin();
        $before = $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`');
        foreach (self::TABLES as $table) {
            $this->assertStatus(302, $this->post($this->route('edit', $table, 1), $this->formValues($this->get($this->route('edit', $table, 1)))));
        }
        $this->assertSame($before, $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`'));
    }

    public function test_an_institution_is_added_with_its_region_wilaya_and_coordinates(): void
    {
        $this->actAsAdmin();
        $form = [
            'name' => 'Université de Béchar', 'acronym' => 'UTMB', 'type' => 'university', 'region_id' => '3', 'wilaya_id' => '6',
            'city' => 'Béchar', 'address' => '', 'lat' => '31,62', 'lng' => '-2.2',
        ];

        $this->assertStatus(302, $this->post($this->route('new', 'institution'), $form));

        $row = $this->row("SELECT * FROM `institution` WHERE `acronym` = 'UTMB'");
        $this->assertSame([3, 6, '31.620000', '-2.200000'], [$row['region_id'], $row['wilaya_id'], $row['lat'], $row['lng']]);
        $this->assertSee('Université de Béchar', $this->get());
        foreach ([['region_id' => '99'], ['type' => 'x'], ['lat' => '120'], ['lat' => 'nord'], ['lng' => '']] as $mistake) {
            $this->assertStatus(422, $this->post($this->route('new', 'institution'), $mistake + $form));
        }
    }

    public function test_the_budget_rule_of_a_program_reaches_the_project_form(): void
    {
        $this->actAsAdmin();
        $this->assertSame('estimate', $this->row('SELECT `budget_mode` FROM `funding_program` WHERE `id` = 3')['budget_mode']);
        $form = $this->formValues($this->get($this->route('edit', 'program', 3)));

        $this->assertStatus(302, $this->post($this->route('edit', 'program', 3), ['budget_mode' => 'none'] + $form));

        $this->assertSame('none', $this->row('SELECT `budget_mode` FROM `funding_program` WHERE `id` = 3')['budget_mode']);
        $this->assertSame([['budget_mode' => 'estimate'], ['budget_mode' => 'none']], [$this->lastAudit()['old_values'], $this->lastAudit()['new_values']]);
        $this->assertStatus(422, $this->post($this->route('edit', 'program', 3), ['website' => 'javascript:alert(1)'] + $form));
    }

    public function test_the_admin_adds_a_call_and_it_is_listed_publicly(): void
    {
        $this->actAsAdmin();
        $form = ['program_id' => '4', 'title' => 'PRFU 2028', 'year' => '2028', 'opens_at' => '2027-09-01', 'deadline' => '2027-11-30'];

        $this->assertStatus(302, $this->post($this->route('new', 'call'), $form));
        $this->assertStatus(422, $this->post($this->route('new', 'call'), ['deadline' => '2027-08-01'] + $form));

        $this->assertSame(self::ADMIN, $this->row("SELECT `created_by` FROM `call` WHERE `title` = 'PRFU 2028'")['created_by']);
        $this->assertSee('PRFU 2028', $this->get(['controller' => 'call', 'action' => 'open']));
    }

    public function test_a_call_used_by_a_project_keeps_its_program(): void
    {
        $this->actAsAdmin();
        $form = $this->formValues($this->get($this->route('edit', 'call', 5)));
        $this->insertProject(['program_id' => 4, 'call_id' => 5]);

        $refused = $this->post($this->route('edit', 'call', 5), ['program_id' => '6'] + $form);

        $this->assertStatus(422, $refused);
        $this->assertSee('id="program_id-error"', $refused);
        $this->assertStatus(302, $this->post($this->route('edit', 'call', 5), ['title' => 'PRFU : campagne prolongée'] + $form));
    }

    public function test_a_new_project_type_and_a_new_failure_cause_are_offered_to_holders(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(302, $this->post($this->route('new', 'type'), ['label' => 'Innovation', 'description' => '']));
        $this->assertStatus(302, $this->post($this->route('new', 'cause'), ['code' => 'ethics', 'label' => 'Avis éthique', 'description' => '', 'applies_abandon' => '1']));
        $this->assertStatus(422, $this->post($this->route('new', 'cause'), ['code' => 'Pas un code', 'label' => 'X', 'applies_abandon' => '1']));

        $intention = $this->insertIntention();
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertSee('Innovation', $this->get(['controller' => 'project', 'action' => 'new']));
        $this->assertSee('Avis éthique', $this->get(['controller' => 'intention', 'action' => 'abandon', 'id' => (string) $intention]));
    }

    public function test_a_country_code_is_two_capital_letters(): void
    {
        $this->actAsAdmin();
        $form = ['iso2' => 'KE', 'name' => 'Kenya', 'continent' => 'AF', 'lat' => '0.5', 'lng' => '38'];
        foreach (['ke', 'KEN', 'K1', 'FR'] as $code) {
            $this->assertStatus(422, $this->post($this->route('new', 'country'), ['iso2' => $code] + $form));
        }
        $this->assertStatus(302, $this->post($this->route('new', 'country'), $form));
    }

    // ---------------------------------------------------------------
    // Logical deletion
    // ---------------------------------------------------------------

    public function test_a_deleted_type_disappears_from_the_admin_and_holder_screens_and_is_audited(): void
    {
        $this->actAsAdmin();
        $this->assertSee('Formation', $this->get($this->route('index', 'type')));

        $this->assertRedirect('index.php?controller=reference&action=index&table=type', $this->post($this->route('delete', 'type', 4)));

        $row = $this->row('SELECT * FROM `project_type` WHERE `id` = 4');
        $this->assertSame([$this->clock->now()->format('Y-m-d H:i:s'), self::ADMIN], [$row['deleted_at'], $row['deleted_by']]);
        $audit = $this->lastAudit();
        $this->assertSame(['soft_delete', 'project_type', 4, 'Formation', null], [$audit['action'], $audit['entity_type'], $audit['entity_id'], $audit['old_values']['label'], $audit['new_values']]);
        $this->get(); // shows the confirmation message, which names the record
        $this->assertDontSee('<td>Formation</td>', $this->get($this->route('index', 'type')));
        $this->assertStatus(404, $this->get($this->route('edit', 'type', 4)));
        $this->assertStatus(404, $this->post($this->route('delete', 'type', 4)));
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertDontSee('Formation</option>', $this->get(['controller' => 'project', 'action' => 'new']));
    }

    public function test_the_superadmin_does_not_see_deleted_records_in_these_lists_either(): void
    {
        $this->actingAs(5, 'devteam', 'superadmin');
        $this->assertStatus(302, $this->post($this->route('delete', 'type', 4)));
        $this->get();
        $this->assertDontSee('<td>Formation</td>', $this->get($this->route('index', 'type')));
    }

    public function test_a_deleted_program_disappears_from_the_public_pages_with_its_calls_and_from_the_statistics(): void
    {
        $this->insertProject(['program_id' => 4, 'status' => 'draft', 'archived_at' => '2026-12-01 10:00:00']);
        $this->actAsAdmin();
        $chart = ['controller' => 'dashboard', 'action' => 'breakdowns'];
        $this->assertSee('PRFU', $this->get($chart));
        $this->assertSee('PRFU : campagne 2027', $this->get($this->route('index', 'call')));

        $this->assertStatus(302, $this->post($this->route('delete', 'program', 4)));

        $this->get();
        foreach ([$chart, [], ['controller' => 'call', 'action' => 'open'], $this->route('index', 'call'), $this->route('index', 'program'), $this->route('new', 'call')] as $page) {
            $this->assertDontSee('PRFU', $this->get($page));
        }
    }

    public function test_a_record_used_by_an_active_project_or_intention_is_not_deleted(): void
    {
        $this->actAsAdmin();
        $before = $this->row("SELECT COUNT(*) AS `n` FROM `audit_log` WHERE `action` = 'soft_delete'");
        $cause = $this->insertProject(['status' => 'refused']);
        $abandoned = $this->insertIntention(['status' => 'abandoned']);
        $this->insertProject(['program_id' => 3, 'call_id' => 3, 'project_type_id' => 2]);
        $this->insertIntention(['program_id' => 5, 'call_id' => 4, 'project_type_id' => 3]);
        $this->insert('project_failure_cause', ['project_id' => $cause, 'cause_id' => 4, 'context' => 'refusal', 'is_primary' => 1]);
        $this->insert('intention_failure_cause', ['intention_id' => $abandoned, 'cause_id' => 3, 'is_primary' => 1]);

        foreach ([['program', 3], ['call', 3], ['type', 2], ['program', 5], ['call', 4], ['type', 3], ['cause', 4], ['cause', 3], ['institution', 1]] as [$table, $id]) {
            $response = $this->post($this->route('delete', $table, $id));
            $this->assertStatus(409, $response);
            $this->assertSee('Suppression refusée', $response);
            $this->assertStatus(200, $this->get($this->route('edit', $table, $id)));
        }
        $this->assertSee('1 intention active', $this->post($this->route('delete', 'type', 3)));
        $this->assertSame($before, $this->row("SELECT COUNT(*) AS `n` FROM `audit_log` WHERE `action` = 'soft_delete'"));
    }

    public function test_archived_work_and_converted_intentions_do_not_prevent_a_deletion(): void
    {
        $this->actAsAdmin();
        $this->insertProject(['project_type_id' => 4, 'archived_at' => '2026-12-01 10:00:00']);
        $this->insertIntention(['project_type_id' => 4, 'archived_at' => '2026-12-01 10:00:00']);
        $this->insertIntention(['project_type_id' => 4, 'status' => 'converted']);

        $this->assertStatus(302, $this->post($this->route('delete', 'type', 4)));
    }

    public function test_a_project_whose_type_was_deleted_is_not_unarchived(): void
    {
        $this->actAsAdmin();
        $archived = ['archived_at' => '2026-12-01 10:00:00'];
        $deleted = $this->insertProject(['project_type_id' => 4] + $archived);
        $fine = $this->insertProject(['project_type_id' => 1] + $archived);
        $this->post($this->route('delete', 'type', 4));
        $unarchive = ['controller' => 'project', 'action' => 'unarchive'];

        $this->post($unarchive + ['id' => (string) $deleted]);
        $this->post($unarchive + ['id' => (string) $fine]);

        $this->assertTrue($this->row("SELECT `archived_at` FROM `project` WHERE `id` = $deleted")['archived_at'] !== null, 'Le projet reste archivé.');
        $this->assertSame(null, $this->row("SELECT `archived_at` FROM `project` WHERE `id` = $fine")['archived_at']);
    }

    public function test_the_lists_of_projects_no_longer_name_a_deleted_type_program_or_call(): void
    {
        $this->actAsAdmin();
        $project = $this->insertProject(['project_type_id' => 4, 'program_id' => 3, 'call_id' => 3, 'archived_at' => '2026-12-01 10:00:00']);
        $this->insert('project_partner', ['project_id' => $project, 'partner_id' => 1, 'role' => 'partner']);
        $this->insert('evaluation_feedback', ['project_id' => $project, 'kind' => 'comment', 'body' => 'Un avis', 'received_on' => '2026-12-01', 'recorded_by' => 2, 'recorded_at' => '2026-12-01 10:00:00']);
        $lists = [
            [1, 'admin', 'admin', null, ['controller' => 'table', 'action' => 'results', 'archived' => '1', 'previous' => '1']],
            [1, 'admin', 'admin', null, ['controller' => 'partner', 'action' => 'show', 'id' => '1']],
            [1, 'admin', 'admin', null, ['controller' => 'analysis', 'action' => 'feedback_results']],
            [2, 'user', 'holder', 1, ['controller' => 'project', 'action' => 'index', 'archived' => '1']],
        ];
        foreach ($lists as [$id, $name, $role, $institution, $page]) {
            $this->actingAs($id, $name, $role, $institution);
            $this->assertSee('PHC Tassili', $this->get($page));
        }
        $this->actAsAdmin();
        foreach ([['call', 3], ['program', 3], ['type', 4]] as [$table, $id]) {
            $this->assertStatus(302, $this->post($this->route('delete', $table, $id)));
        }
        $this->get();
        foreach ($lists as [$id, $name, $role, $institution, $page]) {
            $this->actingAs($id, $name, $role, $institution);
            $response = $this->get($page);
            $this->assertSee('Projet témoin', $response);
            $this->assertDontSee('PHC Tassili', $response);
            $this->assertDontSee('<td>Formation</td>', $response);
        }
    }

    public function test_the_free_text_cause_stays_available_everywhere_and_algeria_keeps_its_code(): void
    {
        $this->actAsAdmin();
        $other = $this->formValues($this->get($this->route('edit', 'cause', 7)));
        $this->assertStatus(422, $this->post($this->route('edit', 'cause', 7), ['applies_refusal' => ''] + $other));
        $this->assertStatus(302, $this->post($this->route('edit', 'cause', 7), ['label' => 'Autre raison'] + $other));

        $id = $this->row("SELECT `id` FROM `country` WHERE `iso2` = 'DZ'")['id'];
        $algeria = $this->formValues($this->get($this->route('edit', 'country', $id)));
        $this->assertStatus(422, $this->post($this->route('edit', 'country', $id), ['iso2' => 'XX'] + $algeria));
    }

    public function test_a_place_is_kept_while_an_institution_or_a_partner_is_there(): void
    {
        $this->actAsAdmin();
        $this->assertSee('établissements', $this->post($this->route('delete', 'region', 1)));
        $this->assertStatus(409, $this->post($this->route('delete', 'wilaya', 6)));
        $country = $this->row('SELECT `country_id` FROM `partner` WHERE `id` = 1')['country_id'];
        $this->assertStatus(409, $this->post($this->route('delete', 'country', $country)));

        $empty = $this->insert('region', ['code' => 'SUD', 'name' => 'Sud']);
        $this->assertStatus(302, $this->post($this->route('delete', 'region', $empty)));
        // Its code stays reserved: the message says why.
        $this->assertSee('supprimé', $this->post($this->route('new', 'region'), ['code' => 'SUD', 'name' => 'Sud']));
    }

    public function test_the_free_text_cause_is_never_deleted(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(409, $this->post($this->route('delete', 'cause', 7)));
    }

    public function test_an_institution_in_use_can_be_deactivated_instead_and_reactivated(): void
    {
        $this->actAsAdmin();
        $activate = $this->route('activate', 'institution', 1);
        $deactivate = $this->route('deactivate', 'institution', 1);

        $refused = $this->post($this->route('delete', 'institution', 1));
        $this->assertStatus(409, $refused);
        $this->assertSee('action="index.php?controller=reference&amp;action=deactivate&amp;table=institution&amp;id=1"', $refused);

        $this->assertStatus(302, $this->post($deactivate));
        $this->assertSame([['is_active' => 1], ['is_active' => 0]], [$this->lastAudit()['old_values'], $this->lastAudit()['new_values']]);
        $this->assertSee('Désactivé', $this->get($this->route('index', 'institution')));
        $visitor = $this->session;
        $this->session = [];
        $this->assertDontSee('ESI — ', $this->get(['controller' => 'auth', 'action' => 'signup']));
        $this->session = $visitor;

        $this->assertStatus(302, $this->post($activate));
        $this->assertSame(1, $this->row('SELECT `is_active` FROM `institution` WHERE `id` = 1')['is_active']);
        // Only institutions have an active flag.
        $this->assertStatus(404, $this->post($this->route('deactivate', 'region', 1)));
    }

    public function test_deleting_and_deactivating_ask_for_confirmation_first(): void
    {
        $this->actAsAdmin();
        foreach (self::TABLES as $table) {
            $page = $this->get($this->route('index', $table));
            $this->assertSee('id="confirm-modal"', $page);
            $this->assertEveryButtonAsks('delete', $page);
        }
        $this->assertEveryButtonAsks('deactivate', $this->get($this->route('index', 'institution')));
        $this->assertSee('data-confirm="Désactiver « ', $this->get($this->route('index', 'institution')));
        // The other way out offered when a deletion is refused asks too.
        $this->assertEveryButtonAsks('deactivate', $this->post($this->route('delete', 'institution', 1)));
    }

    /** Each form that posts to this action carries the message of the pop-up, and there is at least one. */
    private function assertEveryButtonAsks(string $action, Response $page): void
    {
        preg_match_all('#<form method="post" action="[^"]*action=' . $action . '&amp;[^>]*>#', $page->body, $forms);
        $this->assertTrue($forms[0] !== [], "Aucun bouton « $action ».");
        foreach ($forms[0] as $form) {
            $this->assertTrue(str_contains($form, 'data-confirm="'), "Sans confirmation : $form");
        }
    }

    public function test_a_delete_needs_the_csrf_token(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(403, $this->post($this->route('delete', 'type', 4), ['csrf_token' => 'faux']));
        $this->assertSame(null, $this->row('SELECT `deleted_at` FROM `project_type` WHERE `id` = 4')['deleted_at']);
    }

    // ---------------------------------------------------------------
    // Logos
    // ---------------------------------------------------------------

    private const PNG = "\x89PNG\r\n\x1A\n" . 'contenu du logo';

    private function uploadLogo(string $kind, int $id, string $content): Response
    {
        $path = $this->uploadDir . DIRECTORY_SEPARATOR . 'tmp_' . bin2hex(random_bytes(4));
        file_put_contents($path, $content);
        $file = ['name' => 'logo.png', 'type' => 'image/png', 'tmp_name' => $path, 'error' => UPLOAD_ERR_OK, 'size' => strlen($content)];
        $query = ['controller' => 'logo', 'action' => 'upload', 'kind' => $kind, 'id' => (string) $id];
        return $this->app()->handle(new Request('POST', $query, ['csrf_token' => $this->csrfToken()], ['logo' => $file], new Session($this->session), '127.0.0.1'));
    }

    private function logo(string $kind, int $id): Response
    {
        return $this->get(['controller' => 'logo', 'action' => 'show', 'kind' => $kind, 'id' => (string) $id]);
    }

    public function test_the_logo_of_an_institution_is_stored_audited_and_shown_to_visitors(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(404, $this->logo('institution', 1));

        $this->assertRedirect('index.php?controller=reference&action=edit&table=institution&id=1', $this->uploadLogo('institution', 1, self::PNG));

        $stored = $this->row('SELECT `logo_path` FROM `institution` WHERE `id` = 1')['logo_path'];
        $this->assertTrue(preg_match('/^[0-9a-f]{32}$/', $stored) === 1, 'Nom aléatoire.');
        $this->assertTrue(is_file($this->uploadDir . "/institutions/1/$stored"), 'Fichier rangé dans le dossier des téléversements.');
        $this->assertSame([['logo_path' => null], ['logo_path' => $stored]], [$this->lastAudit()['old_values'], $this->lastAudit()['new_values']]);
        $this->session = [];
        $image = $this->logo('institution', 1);
        $this->assertStatus(200, $image);
        $this->assertSame(['image/png', self::PNG], [$image->headers['Content-Type'], $image->body]);
        $this->assertSee('controller=logo&amp;action=show&amp;kind=institution&amp;id=1', $this->get());
    }

    public function test_a_partner_logo_is_shown_on_its_page_to_those_who_may_read_it(): void
    {
        $this->actAsAdmin();
        $page = ['controller' => 'partner', 'action' => 'show', 'id' => '1'];
        $this->assertSee('type="file"', $this->get($page));

        $this->assertRedirect('index.php?controller=partner&action=show&id=1', $this->uploadLogo('partner', 1, self::PNG));

        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertSee('controller=logo&amp;action=show&amp;kind=partner&amp;id=1', $this->get($page));
        $this->assertDontSee('type="file"', $this->get($page));
        $this->assertStatus(200, $this->logo('partner', 1));
        $this->assertStatus(403, $this->uploadLogo('partner', 1, self::PNG));
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertStatus(403, $this->logo('partner', 1));
    }

    public function test_a_logo_is_a_real_jpg_or_png_file(): void
    {
        $this->actAsAdmin();
        foreach (["%PDF-1.4\n", '<svg xmlns="http://www.w3.org/2000/svg"/>', ''] as $content) {
            $this->assertStatus(422, $this->uploadLogo('institution', 1, $content));
        }
        $this->assertStatus(422, $this->uploadLogo('partner', 1, 'texte'));
        $this->assertStatus(404, $this->uploadLogo('institution', 999, self::PNG));
        $this->assertStatus(404, $this->uploadLogo('account', 1, self::PNG));
        $this->assertSame(null, $this->row('SELECT `logo_path` FROM `institution` WHERE `id` = 1')['logo_path']);
    }

    public function test_the_logo_of_a_deleted_institution_is_no_longer_served(): void
    {
        $this->actAsAdmin();
        $id = $this->insert('institution', ['name' => 'Institut vide', 'region_id' => 1, 'wilaya_id' => 6]);
        $this->uploadLogo('institution', $id, self::PNG);
        $this->assertStatus(200, $this->logo('institution', $id));
        $this->assertStatus(302, $this->post($this->route('delete', 'institution', $id)));
        $this->assertStatus(404, $this->logo('institution', $id));
    }

    // ---------------------------------------------------------------
    // Settings
    // ---------------------------------------------------------------

    private const QUIET = ['controller' => 'admin', 'action' => 'setting', 'key' => 'followup_quiet_days'];

    public function test_a_new_follow_up_threshold_changes_the_manager_list_and_is_audited(): void
    {
        $project = $this->insertProject(['updated_at' => $this->clock->now()->modify('-20 days')->format('Y-m-d H:i:s')]);
        $followup = ['controller' => 'manager', 'action' => 'followup'];
        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertDontSee("action=show&amp;id=$project\"", $this->get($followup));

        $this->actAsAdmin();
        $this->assertSee('value="60"', $this->get(self::QUIET));
        $this->assertRedirect('index.php?controller=admin&action=index', $this->post(self::QUIET, ['value' => '15']));
        $this->assertSee('<td>15</td>', $this->get(['controller' => 'admin', 'action' => 'index']));
        $audit = $this->lastAudit();
        $this->assertSame(['update', 'setting'], [$audit['action'], $audit['entity_type']]);
        $this->assertSame([['followup_quiet_days' => '60'], ['followup_quiet_days' => '15']], [$audit['old_values'], $audit['new_values']]);

        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertSee("action=show&amp;id=$project\"", $this->get($followup));
    }

    public function test_a_threshold_is_a_whole_number_above_zero_and_a_text_is_never_empty(): void
    {
        $this->actAsAdmin();
        foreach (['0', '-5', 'abc', '', '99999'] as $value) {
            $this->assertStatus(422, $this->post(self::QUIET, ['value' => $value]));
        }
        $this->assertStatus(422, $this->post(['key' => 'site_name'] + self::QUIET, ['value' => ' ']));
        $this->assertStatus(404, $this->get(['key' => 'inconnu'] + self::QUIET));
        $this->assertSame('60', $this->row("SELECT `value` FROM `setting` WHERE `key` = 'followup_quiet_days'")['value']);
    }

    public function test_only_the_admin_roles_change_a_setting(): void
    {
        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertStatus(403, $this->post(self::QUIET, ['value' => '1']));
    }

    // ---------------------------------------------------------------

    /** What a browser would send back from the page's record form, as it was opened. */
    private function formValues(Response $page): array
    {
        libxml_use_internal_errors(true); // libxml does not know the HTML5 tags
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $page->body);
        $xpath = new \DOMXPath($dom);
        $form = '//main//form[contains(@action, "action=edit")]';
        $values = [];
        foreach ($xpath->query("$form//input[@name and @type != 'checkbox'] | $form//input[@checked]") as $input) {
            $values[$input->getAttribute('name')] = $input->getAttribute('value');
        }
        foreach ($xpath->query("$form//textarea") as $area) {
            $values[$area->getAttribute('name')] = $area->textContent;
        }
        foreach ($xpath->query("$form//select") as $select) {
            $chosen = $xpath->query('.//option[@selected]', $select)->item(0);
            $values[$select->getAttribute('name')] = $chosen === null ? '' : $chosen->getAttribute('value');
        }
        $this->assertTrue(count($values) > 1, 'Formulaire introuvable.');
        return $values;
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    private function insertProject(array $values = []): int
    {
        return $this->insert('project', $values + ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet témoin', 'scope' => 'national', 'project_type_id' => 1]);
    }

    private function insertIntention(array $values = []): int
    {
        return $this->insert('intention', $values + ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Intention témoin', 'idea' => 'Une idée']);
    }
}
