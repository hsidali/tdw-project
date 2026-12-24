<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The project page and the intention page: who may open them, every section, and the read-only rendering for the ministry. */
final class ProjectPageTest extends TestCase
{
    private const PROJECT = ['controller' => 'project', 'action' => 'show'];
    private const INTENTION = ['controller' => 'intention', 'action' => 'show'];

    /** Seeded: holder 2 and manager 3 belong to institution 1; ministry 4; admin 1; superadmin 5. */
    private const HOLDER = 2;
    private const MANAGER = 3;

    /** The section headings of the project page. */
    private const PROJECT_SECTIONS = ['Fiche du projet', 'Partenaires', 'Documents', 'Décision', 'Causes d\'échec', 'Retours d\'évaluateurs', 'Demandes d\'aide', 'Historique'];
    private const INTENTION_SECTIONS = ['L\'idée', 'Causes d\'abandon', 'Demandes d\'aide', 'Historique'];

    // ---------------------------------------------------------------
    // Who may open the project page
    // ---------------------------------------------------------------

    public function test_the_holder_manager_ministry_admin_and_superadmin_open_a_project(): void
    {
        $id = $this->insertProject();
        foreach ([[self::HOLDER, 'user', 'holder', 1], [self::MANAGER, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null], [1, 'admin', 'admin', null], [5, 'superadmin', 'superadmin', null]] as $account) {
            $this->actingAs(...$account);
            $this->assertStatus(200, $this->get(self::PROJECT + ['id' => (string) $id]));
        }
    }

    public function test_another_holder_and_another_institutions_manager_are_refused(): void
    {
        $id = $this->insertProject();
        $this->actingAs($this->insertAccount('holder', 1), 'other', 'holder', 1);
        $this->assertStatus(403, $this->get(self::PROJECT + ['id' => (string) $id]));
        $this->actingAs($this->insertAccount('manager', 2), 'other2', 'manager', 2);
        $this->assertStatus(403, $this->get(self::PROJECT + ['id' => (string) $id]));
    }

    public function test_a_visitor_goes_to_the_login_page_and_an_unknown_project_is_a_404(): void
    {
        $id = $this->insertProject();
        $this->assertStatus(302, $this->get(self::PROJECT + ['id' => (string) $id]));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(404, $this->get(self::PROJECT + ['id' => '999999']));
    }

    // ---------------------------------------------------------------
    // Sections
    // ---------------------------------------------------------------

    public function test_every_section_is_present_with_an_empty_state_on_a_bare_project(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PROJECT + ['id' => (string) $this->insertProject()]);

        foreach (self::PROJECT_SECTIONS as $heading) {
            $this->seeText($heading, $page);
        }
        foreach (['Aucun partenaire', 'Aucun document', 'Aucune décision', 'Aucune cause', 'Aucun retour', 'Aucune demande d\'aide'] as $empty) {
            $this->seeText($empty, $page);
        }
    }

    public function test_a_complete_project_shows_its_data_in_every_section(): void
    {
        $id = $this->insertProject('refused');
        $this->db->prepare(
            "UPDATE `project` SET `summary` = 'Un résumé unique', `call_id` = ?, `program_id` = 3, `estimated_budget` = 12500.50, `currency` = 'EUR',
                    `start_date` = '2027-01-01', `end_date` = '2028-06-30', `decision_date` = '2026-11-15' WHERE `id` = ?"
        )->execute([$this->insertCall(), $id]);
        $this->db->prepare("INSERT INTO `project_partner` (`project_id`, `partner_id`, `role`) VALUES (?, ?, 'coordinator')")->execute([$id, $this->insertPartner()]);
        $this->db->prepare("INSERT INTO `project_document` (`project_id`, `doc_type`, `original_name`, `stored_name`, `file_type`, `size`, `uploaded_at`, `uploaded_by`) VALUES (?, 'application', 'dossier-unique.pdf', 'abcabcabcabcabcabcabcabcabcabcab', 'application/pdf', 10, '2026-11-01 10:00:00', ?)")->execute([$id, self::HOLDER]);
        $this->db->prepare("INSERT INTO `project_failure_cause` (`project_id`, `cause_id`, `context`, `is_primary`) VALUES (?, (SELECT `id` FROM `failure_cause` WHERE `applies_refusal` = 1 LIMIT 1), 'refusal', 1)")->execute([$id]);
        $this->db->prepare("INSERT INTO `evaluation_feedback` (`project_id`, `kind`, `body`, `received_on`, `recorded_by`, `recorded_at`) VALUES (?, 'comment', 'Retour unique', '2026-11-16', ?, '2026-11-16 10:00:00')")->execute([$id, self::HOLDER]);
        $this->db->prepare("INSERT INTO `help_request` (`project_id`, `holder_id`, `institution_id`, `help_need`, `message`, `status`, `created_at`) VALUES (?, ?, 1, 'budget', 'Aide', 'open', '2026-11-02 10:00:00')")->execute([$id, self::HOLDER]);

        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PROJECT + ['id' => (string) $id]);

        foreach (['Un résumé unique', 'Partenaire Unique', 'dossier-unique.pdf', 'Retour unique', 'Appel Unique', '12 500,50 EUR', '01/01/2027', '30/06/2028', '15/11/2026', 'Budget'] as $text) {
            $this->seeText($text, $page);
        }
        $this->seeText('Établissement', $page);
        $this->seeText('Région', $page);
        $this->seeText('Porteur', $page);
        $this->seeText('Refusé', $page);
        $this->assertDontSee('&lt;', $page); // no HTML shown as text
        $this->seeText('Historique', $page);
        $this->dontSeeText('Aucun partenaire', $page);
        $this->dontSeeText('Aucune demande d\'aide', $page);
    }

    // ---------------------------------------------------------------
    // Actions follow the policy
    // ---------------------------------------------------------------

    public function test_the_ministry_sees_no_action_and_every_action_is_refused(): void
    {
        $id = $this->insertProject('submitted');
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PROJECT + ['id' => (string) $id]);

        foreach (['Enregistrer la décision', 'Archiver', 'Demander de l\'aide', 'Ajouter un document', 'Annuler la déclaration', 'Ajouter un retour', 'Le projet est maintenant', 'Gérer les partenaires'] as $action) {
            $this->dontSeeText($action, $page);
        }
        $q = ['id' => (string) $id];
        foreach (['declare', 'upload', 'feedback', 'cancel'] as $action) {
            $this->assertStatus(403, $this->post(['controller' => 'project', 'action' => $action] + $q, ['status' => 'evaluation']));
        }
        foreach (['edit', 'decide', 'archive', 'partners'] as $action) {
            $this->assertStatus(403, $this->get(['controller' => 'project', 'action' => $action] + $q));
        }
        $this->assertStatus(403, $this->get(['controller' => 'help', 'action' => 'new', 'project' => (string) $id]));
    }

    public function test_the_holder_sees_the_actions_the_state_allows(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $page = $this->get(self::PROJECT + ['id' => (string) $this->insertProject('submitted')]);
        foreach (['Enregistrer la décision', 'Archiver', 'Demander de l\'aide', 'Ajouter un document'] as $action) {
            $this->seeText($action, $page);
        }
        $draft = $this->get(self::PROJECT + ['id' => (string) $this->insertProject('draft')]);
        $this->seeText('Modifier', $draft);
        $this->dontSeeText('Enregistrer la décision', $draft);
    }

    public function test_the_manager_standing_in_sees_the_action_buttons(): void
    {
        $this->actingAs(self::MANAGER, 'manager', 'manager', 1);
        $page = $this->get(self::PROJECT + ['id' => (string) $this->insertProject('draft')]);
        $this->seeText('Archiver', $page);
        $this->seeText('Modifier', $page);
    }

    // ---------------------------------------------------------------
    // Intention page
    // ---------------------------------------------------------------

    public function test_the_same_roles_open_an_intention(): void
    {
        $id = $this->insertIntention();
        foreach ([[self::HOLDER, 'user', 'holder', 1], [self::MANAGER, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null], [1, 'admin', 'admin', null], [5, 'superadmin', 'superadmin', null]] as $account) {
            $this->actingAs(...$account);
            $this->assertStatus(200, $this->get(self::INTENTION + ['id' => (string) $id]));
        }
        $this->actingAs($this->insertAccount('holder', 1), 'other', 'holder', 1);
        $this->assertStatus(403, $this->get(self::INTENTION + ['id' => (string) $id]));
        $this->actingAs($this->insertAccount('manager', 2), 'other2', 'manager', 2);
        $this->assertStatus(403, $this->get(self::INTENTION + ['id' => (string) $id]));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(404, $this->get(self::INTENTION + ['id' => '999999']));
    }

    public function test_an_intention_shows_every_section_and_its_data(): void
    {
        $id = $this->insertIntention('abandoned');
        $this->db->prepare("INSERT INTO `intention_failure_cause` (`intention_id`, `cause_id`, `is_primary`) VALUES (?, (SELECT `id` FROM `failure_cause` WHERE `applies_abandon` = 1 LIMIT 1), 1)")->execute([$id]);
        $this->db->prepare("INSERT INTO `help_request` (`intention_id`, `holder_id`, `institution_id`, `help_need`, `message`, `status`, `created_at`) VALUES (?, ?, 1, 'finding_partners', 'Aide', 'open', '2026-11-02 10:00:00')")->execute([$id, self::HOLDER]);
        $this->db->prepare("INSERT INTO `status_history` (`intention_id`, `action`, `from_status`, `to_status`, `event_date`, `recorded_at`, `recorded_by`) VALUES (?, 'create', NULL, 'open', '2026-11-01', '2026-11-01 10:00:00', ?)")->execute([$id, self::HOLDER]);

        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::INTENTION + ['id' => (string) $id]);

        foreach (self::INTENTION_SECTIONS as $heading) {
            $this->seeText($heading, $page);
        }
        $this->seeText('Une idée unique', $page);
        $this->assertDontSee('&lt;', $page); // no HTML shown as text
        $this->seeText('Abandonnée', $page);
        $this->seeText('Trouver des partenaires', $page);
        $this->seeText('01/11/2026', $page);
        $this->dontSeeText('Aucune demande d\'aide', $page);
    }

    public function test_an_open_intention_shows_empty_states_and_no_causes_section_content(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::INTENTION + ['id' => (string) $this->insertIntention()]);
        $this->seeText('Aucune demande d\'aide', $page);
        $this->dontSeeText('Causes d\'abandon', $page);
    }

    public function test_the_ministry_sees_no_intention_action_and_they_are_refused(): void
    {
        $id = $this->insertIntention();
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::INTENTION + ['id' => (string) $id]);
        foreach (['Convertir en projet', 'Abandonner', 'Archiver', 'Demander de l\'aide'] as $action) {
            $this->dontSeeText($action, $page);
        }
        foreach (['abandon', 'archive'] as $action) {
            $this->assertStatus(403, $this->post(['controller' => 'intention', 'action' => $action, 'id' => (string) $id]));
        }
        $this->assertStatus(403, $this->get(['controller' => 'help', 'action' => 'new', 'intention' => (string) $id]));
    }

    public function test_the_holder_sees_the_intention_actions(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $page = $this->get(self::INTENTION + ['id' => (string) $this->insertIntention()]);
        foreach (['Convertir en projet', 'Abandonner', 'Archiver', 'Demander de l\'aide'] as $action) {
            $this->seeText($action, $page);
        }
    }

    public function test_the_admin_sees_the_unarchive_button_the_ministry_does_not(): void
    {
        $id = $this->insertProject('draft');
        $this->db->exec("UPDATE `project` SET `archived_at` = '2026-11-20 10:00:00' WHERE `id` = $id");
        $this->actingAs(1, 'admin', 'admin');
        $this->seeText('Désarchiver', $this->get(self::PROJECT + ['id' => (string) $id]));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->dontSeeText('Désarchiver', $this->get(self::PROJECT + ['id' => (string) $id]));
    }

    public function test_a_manager_standing_in_is_not_offered_the_conversion_of_an_intention(): void
    {
        $this->actingAs(self::MANAGER, 'manager', 'manager', 1);
        $page = $this->get(self::INTENTION + ['id' => (string) $this->insertIntention()]);
        $this->seeText('Abandonner', $page);
        $this->dontSeeText('Convertir en projet', $page);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /** assertSee on the text as a reader sees it: apostrophes and accents are not HTML entities. */
    private function seeText(string $needle, \App\Core\Response $page): void
    {
        $this->assertTrue(str_contains(html_entity_decode($page->body, ENT_QUOTES, 'UTF-8'), $needle), "La page ne contient pas « $needle ».");
    }

    private function dontSeeText(string $needle, \App\Core\Response $page): void
    {
        $this->assertTrue(!str_contains(html_entity_decode($page->body, ENT_QUOTES, 'UTF-8'), $needle), "La page contient « $needle » alors qu'elle ne devrait pas.");
    }

    private function insertProject(string $status = 'draft'): int
    {
        $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `status`, `submitted_at`, `created_at`)
             VALUES (?, 1, \'Projet\', \'national\', 1, ?, ?, \'2026-11-01 10:00:00\')'
        )->execute([self::HOLDER, $status, in_array($status, ['draft', 'preparation'], true) ? null : '2026-11-05']);
        return (int) $this->db->lastInsertId();
    }

    private function insertIntention(string $status = 'open'): int
    {
        $this->db->prepare(
            'INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `status`, `created_at`) VALUES (?, 1, \'Idée\', \'Une idée unique\', ?, \'2026-11-01 10:00:00\')'
        )->execute([self::HOLDER, $status]);
        return (int) $this->db->lastInsertId();
    }

    private function insertCall(): int
    {
        $this->db->prepare('INSERT INTO `call` (`program_id`, `title`, `year`) VALUES (3, \'Appel Unique\', 2026)')->execute();
        return (int) $this->db->lastInsertId();
    }

    private function insertPartner(): int
    {
        $this->db->prepare("INSERT INTO `partner` (`name`, `normalized_name`, `country_id`, `city`, `type`) VALUES ('Partenaire Unique', 'partenaire unique', 1, 'Lyon', 'university')")->execute();
        return (int) $this->db->lastInsertId();
    }

    private function insertAccount(string $role, int $institutionId): int
    {
        static $n = 0;
        $n++;
        $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`) VALUES (?, ?, 'x', 'Autre', ?, ?, 'active')"
        )->execute(["extra$n", "extra$n@example.org", $role, $institutionId]);
        return (int) $this->db->lastInsertId();
    }
}
