<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/** The superadmin sees what was logically deleted, table by table, and puts it back. */
final class TrashTest extends TestCase
{
    /** Seeded: superadmin 5, admin 1 (Nadia Meziane), holder 2 and manager 3 of institution 1 (ESI), ministry 4. Institution 2 (USTHB) has no manager. */
    private const SUPERADMIN = 5;
    private const DELETED = ['deleted_at' => '2026-11-10 09:30:00', 'deleted_by' => 1];

    private function trash(string $table, array $more = []): Response
    {
        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        return $this->get(['controller' => 'trash', 'action' => 'index', 'table' => $table] + $more);
    }

    private function restore(string $table, int|string $id): Response
    {
        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        return $this->post(['controller' => 'trash', 'action' => 'restore', 'table' => $table, 'id' => (string) $id]);
    }

    private function asAdmin(array $query): Response
    {
        $this->actingAs(1, 'admin', 'admin');
        return $this->get($query);
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    private function delete(string $table, int $id): void
    {
        $this->db->exec("UPDATE `$table` SET `deleted_at` = '2026-11-10 09:30:00', `deleted_by` = 1 WHERE `id` = $id");
    }

    private function deletedAt(string $table, int $id): ?string
    {
        return $this->db->query("SELECT `deleted_at` FROM `$table` WHERE `id` = $id")->fetchColumn();
    }

    private function insertAccount(array $values): int
    {
        return $this->insert('account', $values + ['email' => $values['username'] . '@example.dz', 'password_hash' => 'x', 'full_name' => 'Nom ' . $values['username'],
            'role' => 'holder', 'institution_id' => 1, 'status' => 'active']);
    }

    // ---------------------------------------------------------------
    // The page
    // ---------------------------------------------------------------

    public function test_a_table_lists_only_its_deleted_records_with_who_deleted_them_and_when(): void
    {
        $this->insert('project_type', ['label' => 'Type supprimé'] + self::DELETED);
        $this->insert('project_type', ['label' => 'Type gardé']);

        $page = $this->trash('project_type');

        $this->assertStatus(200, $page);
        foreach (['Type supprimé', 'Nadia Meziane', '10/11/2026 09:30', 'Restaurer'] as $text) {
            $this->assertSee($text, $page);
        }
        $this->assertDontSee('Type gardé', $page);
    }

    public function test_every_table_with_logical_deletion_has_its_tab(): void
    {
        $tables = $this->db->query("SELECT `table_name` FROM `information_schema`.`columns` WHERE `table_schema` = DATABASE() AND `column_name` = 'deleted_at' ORDER BY 1")->fetchAll(\PDO::FETCH_COLUMN);
        $this->assertSame(11, count($tables));
        $page = $this->trash('account');
        foreach ($tables as $table) {
            $this->assertSee("controller=trash&amp;action=index&amp;table=$table\"", $page);
            $this->assertStatus(200, $this->trash($table));
        }
    }

    public function test_an_unknown_table_or_a_record_that_is_not_deleted_is_not_found(): void
    {
        $this->assertStatus(404, $this->trash('setting'));
        $this->assertStatus(404, $this->restore('setting', 1));
        $this->assertStatus(404, $this->restore('region', 1));
        $this->assertStatus(404, $this->restore('region', 'abc'));
    }

    public function test_the_latest_deletion_comes_first_and_the_list_is_paginated(): void
    {
        for ($i = 1; $i <= 11; $i++) {
            $this->insert('project_type', ['label' => "Type $i.", 'deleted_at' => sprintf('2026-11-%02d 09:00:00', $i), 'deleted_by' => 1]);
        }
        $labels = function (array $more): array {
            preg_match_all('/Type \d+\./', preg_replace('/data-confirm="[^"]*"/', '', $this->trash('project_type', $more)->body), $found);
            return $found[0];
        };
        $this->assertSame(['Type 11.', 'Type 10.'], array_slice($labels([]), 0, 2));
        $this->assertSame(['Type 1.'], $labels(['page' => '2']));
    }

    // ---------------------------------------------------------------
    // Restoring
    // ---------------------------------------------------------------

    public function test_a_restored_record_reappears_in_the_lists_and_leaves_the_trash(): void
    {
        $id = $this->insert('project_type', ['label' => 'Type supprimé'] + self::DELETED);
        $list = ['controller' => 'reference', 'action' => 'index', 'table' => 'type'];
        $this->assertDontSee('Type supprimé', $this->asAdmin($list));

        $this->assertRedirect('index.php?controller=trash&action=index&table=project_type', $this->restore('project_type', $id));

        $trash = $this->trash('project_type');
        $this->assertSee('Élément restauré : Type supprimé.', $trash);
        $this->assertDontSee('<td>Type supprimé</td>', $trash);
        $this->assertSee('Type supprimé', $this->asAdmin($list));
        $this->assertSame(null, $this->db->query("SELECT `deleted_by` FROM `project_type` WHERE `id` = $id")->fetchColumn());
    }

    public function test_a_restoration_is_audit_logged_in_the_superadmins_name(): void
    {
        $id = $this->insert('project_type', ['label' => 'Type supprimé'] + self::DELETED);

        $this->restore('project_type', $id);

        $entry = $this->db->query('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetch();
        $this->assertSame([5, 'superadmin', 'restore', 'project_type', $id], [$entry['account_id'], $entry['account_role'], $entry['action'], $entry['entity_type'], $entry['entity_id']]);
        $this->assertSame(['deleted_at' => '2026-11-10 09:30:00', 'deleted_by' => 1], json_decode($entry['old_values'], true));
        $this->assertSame(['deleted_at' => null, 'deleted_by' => null], json_decode($entry['new_values'], true));
    }

    public function test_a_record_waits_for_the_one_it_belongs_to(): void
    {
        $region = $this->insert('region', ['code' => 'SUD', 'name' => 'Sud'] + self::DELETED);
        $institution = $this->insert('institution', ['name' => 'Université du Sud', 'region_id' => $region, 'wilaya_id' => 1] + self::DELETED);
        $holder = $this->insertAccount(['username' => 'sud', 'institution_id' => $institution] + self::DELETED);
        $program = $this->insert('funding_program', ['name' => 'Programme Sud'] + self::DELETED);
        $call = $this->insert('call', ['title' => 'Appel Sud', 'year' => 2026, 'program_id' => $program] + self::DELETED);
        $country = $this->insert('country', ['name' => 'Pays Sud', 'iso2' => 'ZZ', 'continent' => 'AF', 'lat' => 0, 'lng' => 0] + self::DELETED);
        $partner = $this->insert('partner', ['name' => 'Partenaire Sud', 'normalized_name' => 'partenaire sud', 'country_id' => $country, 'city' => 'X', 'type' => 'other'] + self::DELETED);

        // child, the parent to restore first, the parent's name
        foreach ([
            ['account', $holder, 'Université du Sud'], ['institution', $institution, 'Sud'], ['call', $call, 'Programme Sud'], ['partner', $partner, 'Pays Sud'],
        ] as [$table, $id, $parent]) {
            $refused = $this->restore($table, $id);
            $this->assertStatus(409, $refused);
            $this->assertSee('Restaurez d&#039;abord', $refused);
            $this->assertSee(" : $parent.", $refused);
            $this->assertTrue($this->deletedAt($table, $id) !== null, "$table : toujours supprimé.");
        }
        foreach ([['region', $region], ['institution', $institution], ['account', $holder], ['funding_program', $program], ['call', $call], ['country', $country], ['partner', $partner]] as [$table, $id]) {
            $this->assertStatus(302, $this->restore($table, $id));
            $this->assertSame(null, $this->deletedAt($table, $id));
        }
    }

    public function test_a_restored_account_logs_in_again_and_one_without_institution_needs_none(): void
    {
        $this->delete('account', 2);
        $this->delete('account', 4);
        $login = ['controller' => 'auth', 'action' => 'login'];
        $this->session = [];
        $this->assertStatus(200, $this->post($login, ['username' => 'user', 'password' => 'user']));

        $this->assertStatus(302, $this->restore('account', 2));
        $this->assertStatus(302, $this->restore('account', 4));

        $this->session = [];
        $this->assertStatus(302, $this->post($login, ['username' => 'user', 'password' => 'user']));
    }

    public function test_a_manager_is_not_restored_while_the_institution_has_another_one(): void
    {
        $this->delete('account', 3);
        $new = $this->insertAccount(['username' => 'nouveau', 'full_name' => 'Le Nouveau', 'role' => 'manager']);

        $refused = $this->restore('account', 3);
        $this->assertStatus(409, $refused);
        $this->assertSee('Le Nouveau', $refused);
        $this->assertTrue($this->deletedAt('account', 3) !== null, 'Toujours supprimé.');

        // A holder of that institution is not concerned, and the manager comes back once the place is free.
        $this->delete('account', 2);
        $this->assertStatus(302, $this->restore('account', 2));
        $this->delete('account', $new);
        $this->assertStatus(302, $this->restore('account', 3));
    }

    public function test_a_restored_partner_is_no_longer_merged_and_the_projects_stay_where_they_are(): void
    {
        $project = $this->insert('project', ['holder_id' => 2, 'institution_id' => 1, 'title' => 'P', 'scope' => 'national', 'project_type_id' => 1]);
        $this->insert('project_partner', ['project_id' => $project, 'partner_id' => 1, 'role' => 'partner']);
        $this->actingAs(1, 'admin', 'admin');
        $this->post(['controller' => 'merge', 'action' => 'index', 'kind' => 'partner'], ['keep' => '7', 'duplicate' => '1']);
        $this->assertSee('fusionné dans Lund University', $this->trash('partner'));

        $this->assertStatus(302, $this->restore('partner', 1));

        $this->assertSame([null, null], $this->db->query('SELECT `deleted_at`, `merged_into_id` FROM `partner` WHERE `id` = 1')->fetch(\PDO::FETCH_NUM));
        $this->assertSame([7], $this->db->query("SELECT `partner_id` FROM `project_partner` WHERE `project_id` = $project")->fetchAll(\PDO::FETCH_COLUMN));
        $entry = $this->db->query('SELECT `old_values` FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetchColumn();
        $this->assertSame(7, json_decode($entry, true)['merged_into_id']);
    }

    public function test_a_restored_document_is_back_on_the_page_of_its_project(): void
    {
        $project = $this->insert('project', ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet au document', 'scope' => 'national', 'project_type_id' => 1]);
        $document = $this->insert('project_document', ['project_id' => $project, 'doc_type' => 'budget', 'original_name' => 'budget.pdf', 'stored_name' => str_repeat('a', 32),
            'file_type' => 'application/pdf', 'size' => 10, 'uploaded_by' => 2, 'uploaded_at' => '2026-11-01 10:00:00', 'deleted_at' => '2026-11-10 09:30:00', 'deleted_by' => 2]);
        $trash = $this->trash('project_document');
        foreach (['budget.pdf', 'Projet au document', 'Amine Benali'] as $text) {
            $this->assertSee($text, $trash);
        }

        $this->assertStatus(302, $this->restore('project_document', $document));

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertSee('budget.pdf', $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $project]));
    }
}
