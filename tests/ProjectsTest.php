<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A holder records projects, edits them while they are open, converts intentions, and sees only their own. */
final class ProjectsTest extends TestCase
{
    private const INDEX = ['controller' => 'project', 'action' => 'index'];
    private const NEW = ['controller' => 'project', 'action' => 'new'];
    private const EDIT = ['controller' => 'project', 'action' => 'edit'];
    private const BUDGET = ['controller' => 'project', 'action' => 'budget'];

    /** Seeded: holder 2 ('user') belongs to institution 1 (ESI). */
    private const HOLDER = 2;

    /** Seeded programs: 1 (KA171) fixes its amounts (budget_mode none), 3 (PHC Tassili) and 4 (PRFU) ask for an estimate. Call 3 belongs to program 3. */
    private const NO_BUDGET_PROGRAM = 1;
    private const ESTIMATE_PROGRAM = 3;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
    }

    /** The smallest valid form. */
    private function minimal(array $more = []): array
    {
        return $more + ['title' => 'Mon projet', 'scope' => 'national', 'project_type_id' => '1'];
    }

    // ---------------------------------------------------------------
    // Access
    // ---------------------------------------------------------------

    public function test_only_a_holder_reaches_the_pages(): void
    {
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::INDEX));
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::NEW));

        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertStatus(403, $this->get(self::INDEX));
        $this->assertStatus(403, $this->get(self::NEW));

        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(403, $this->get(self::BUDGET));

        $this->actAsHolder();
        $this->assertStatus(200, $this->get(self::INDEX));
        $this->assertStatus(200, $this->get(self::NEW));
        $this->assertSee('controller=project&amp;action=index', $this->get());
    }

    // ---------------------------------------------------------------
    // Creating
    // ---------------------------------------------------------------

    public function test_a_project_needs_only_a_title_a_scope_and_a_type(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-05 09:30:00');

        $response = $this->post(self::NEW, $this->minimal());

        $this->assertRedirect('index.php?controller=project&action=index', $response);
        $row = $this->db->query("SELECT * FROM `project` WHERE `title` = 'Mon projet'")->fetch();
        $this->assertSame(self::HOLDER, (int) $row['holder_id']);
        $this->assertSame(1, (int) $row['institution_id']);
        $this->assertSame('draft', $row['status']);
        $this->assertSame('national', $row['scope']);
        $this->assertSame(null, $row['intention_id']);
        $this->assertSame(null, $row['program_id']);
        $this->assertSame(null, $row['call_id']);
        $this->assertSame(null, $row['estimated_budget']);
        $this->assertSame(null, $row['archived_at']);
        $this->assertSee('Mon projet', $this->get(self::INDEX));
    }

    public function test_title_scope_and_type_are_each_required(): void
    {
        $this->actAsHolder();

        $noTitle = $this->post(self::NEW, $this->minimal(['title' => ' ']));
        $this->assertStatus(422, $noTitle);
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['scope' => ''])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['scope' => 'galactic'])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['project_type_id' => ''])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['project_type_id' => '999'])));
        $this->assertSame(0, $this->countProjects());
    }

    public function test_the_typed_text_is_shown_again_after_an_error(): void
    {
        $this->actAsHolder();

        $response = $this->post(self::NEW, ['title' => 'Texte gardé', 'scope' => '', 'project_type_id' => '1']);

        $this->assertStatus(422, $response);
        $this->assertSee('value="Texte gardé"', $response);
    }

    public function test_a_project_can_start_in_preparation_but_not_after_submission(): void
    {
        $this->actAsHolder();

        $this->assertStatus(302, $this->post(self::NEW, $this->minimal(['title' => 'En prépa', 'status' => 'preparation'])));
        $this->assertSame('preparation', $this->db->query("SELECT `status` FROM `project` WHERE `title` = 'En prépa'")->fetchColumn());

        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['title' => 'Déjà évalué', 'status' => 'evaluation'])));
        $this->assertSame(1, $this->countProjects());
    }

    public function test_creating_writes_a_history_row_and_an_audit_entry(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-05 09:30:00');

        $this->post(self::NEW, $this->minimal(['title' => 'Tracé']));

        $id = (int) $this->db->query("SELECT `id` FROM `project` WHERE `title` = 'Tracé'")->fetchColumn();
        $history = $this->historyOf('project_id', $id);
        $this->assertSame(1, count($history));
        $this->assertSame('create', $history[0]['action']);
        $this->assertSame('draft', $history[0]['to_status']);
        $this->assertSame(self::HOLDER, (int) $history[0]['recorded_by']);
        $this->assertSame('2026-12-05', $history[0]['event_date']);
        $this->assertSame(null, $history[0]['intention_id']);

        $audit = $this->auditOf('project', 'create', $id);
        $this->assertSame(1, count($audit));
        $this->assertSame(self::HOLDER, (int) $audit[0]['account_id']);
    }

    public function test_the_optional_fields_are_kept(): void
    {
        $this->actAsHolder();

        $this->post(self::NEW, $this->minimal([
            'title' => 'Complet', 'summary' => 'Un résumé.', 'program_id' => (string) self::ESTIMATE_PROGRAM,
            'estimated_budget' => '25000,50', 'currency' => 'EUR', 'start_date' => '2027-01-10', 'end_date' => '2028-01-09',
            'team_note' => 'Deux enseignants, un doctorant.',
        ]));

        $row = $this->db->query("SELECT * FROM `project` WHERE `title` = 'Complet'")->fetch();
        $this->assertSame('Un résumé.', $row['summary']);
        $this->assertSame(self::ESTIMATE_PROGRAM, (int) $row['program_id']);
        $this->assertSame('25000.50', $row['estimated_budget']);
        $this->assertSame('EUR', $row['currency']);
        $this->assertSame('2027-01-10', $row['start_date']);
        $this->assertSame('2028-01-09', $row['end_date']);
        $this->assertSame('Deux enseignants, un doctorant.', $row['team_note']);
    }

    public function test_dates_must_be_real_and_in_order(): void
    {
        $this->actAsHolder();

        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['start_date' => '2027-02-30'])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal(['start_date' => '2027-05-01', 'end_date' => '2027-04-01'])));
        $this->assertSame(0, $this->countProjects());
    }

    // ---------------------------------------------------------------
    // Calls and programs
    // ---------------------------------------------------------------

    public function test_a_call_of_another_program_is_refused(): void
    {
        $this->actAsHolder();

        $response = $this->post(self::NEW, $this->minimal(['program_id' => (string) self::NO_BUDGET_PROGRAM, 'call_id' => '3']));

        $this->assertStatus(422, $response);
        $this->assertSame(0, $this->countProjects());
    }

    public function test_the_program_follows_the_chosen_call(): void
    {
        $this->actAsHolder();

        $this->post(self::NEW, $this->minimal(['title' => 'Par appel', 'call_id' => '3']));

        $row = $this->db->query("SELECT * FROM `project` WHERE `title` = 'Par appel'")->fetch();
        $this->assertSame(3, (int) $row['call_id']);
        $this->assertSame(self::ESTIMATE_PROGRAM, (int) $row['program_id']);
    }

    public function test_the_name_of_an_unlisted_call_is_kept_only_without_a_listed_call(): void
    {
        $this->actAsHolder();

        $this->post(self::NEW, $this->minimal(['title' => 'Appel libre', 'other_call_name' => 'Appel de la fondation X']));
        $this->post(self::NEW, $this->minimal(['title' => 'Appel listé', 'call_id' => '3', 'other_call_name' => 'Ignoré']));

        $free = $this->db->query("SELECT `other_call_name` FROM `project` WHERE `title` = 'Appel libre'")->fetchColumn();
        $listed = $this->db->query("SELECT `other_call_name` FROM `project` WHERE `title` = 'Appel listé'")->fetchColumn();
        $this->assertSame('Appel de la fondation X', $free);
        $this->assertSame(null, $listed);
    }

    // ---------------------------------------------------------------
    // Budget
    // ---------------------------------------------------------------

    public function test_a_budget_sent_for_a_no_budget_program_is_ignored(): void
    {
        $this->actAsHolder();

        $this->post(self::NEW, $this->minimal([
            'title' => 'Mobilité', 'program_id' => (string) self::NO_BUDGET_PROGRAM, 'estimated_budget' => '9000', 'currency' => 'EUR',
        ]));

        $row = $this->db->query("SELECT * FROM `project` WHERE `title` = 'Mobilité'")->fetch();
        $this->assertSame(self::NO_BUDGET_PROGRAM, (int) $row['program_id']);
        $this->assertSame(null, $row['estimated_budget']);
        $this->assertSame(null, $row['currency']);
    }

    public function test_a_budget_without_a_program_is_ignored_too(): void
    {
        $this->actAsHolder();

        $this->post(self::NEW, $this->minimal(['title' => 'Sans programme', 'estimated_budget' => '9000', 'currency' => 'EUR']));

        $this->assertSame(null, $this->db->query("SELECT `estimated_budget` FROM `project` WHERE `title` = 'Sans programme'")->fetchColumn());
    }

    public function test_a_budget_for_an_estimate_program_needs_a_valid_amount_and_currency(): void
    {
        $this->actAsHolder();
        $program = ['program_id' => (string) self::ESTIMATE_PROGRAM];

        $this->assertStatus(422, $this->post(self::NEW, $this->minimal($program + ['estimated_budget' => 'beaucoup', 'currency' => 'EUR'])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal($program + ['estimated_budget' => '-5', 'currency' => 'EUR'])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal($program + ['estimated_budget' => '1000'])));
        $this->assertStatus(422, $this->post(self::NEW, $this->minimal($program + ['estimated_budget' => '1000', 'currency' => 'GBP'])));
        $this->assertSame(0, $this->countProjects());

        // An empty budget is allowed: it is only an estimate.
        $this->assertStatus(302, $this->post(self::NEW, $this->minimal($program)));
    }

    public function test_the_budget_endpoint_tells_whether_a_program_asks_for_one(): void
    {
        $this->actAsHolder();

        $this->assertSame('{"budget":true}', $this->get(self::BUDGET + ['program_id' => (string) self::ESTIMATE_PROGRAM])->body);
        $this->assertSame('{"budget":false}', $this->get(self::BUDGET + ['program_id' => (string) self::NO_BUDGET_PROGRAM])->body);
        $this->assertSame('{"budget":false}', $this->get(self::BUDGET + ['program_id' => ''])->body);
        $this->assertSame('{"budget":false}', $this->get(self::BUDGET + ['program_id' => '999'])->body);
    }

    public function test_the_form_hides_the_budget_block_until_a_program_asks_for_it(): void
    {
        $this->actAsHolder();

        $this->assertSee('id="budget-block" data-url="index.php?controller=project&amp;action=budget" class="d-none"', $this->get(self::NEW));

        $withBudget = $this->post(self::NEW, ['title' => 'x', 'scope' => '', 'project_type_id' => '1', 'program_id' => (string) self::ESTIMATE_PROGRAM]);
        $this->assertSee('id="budget-block" data-url="index.php?controller=project&amp;action=budget" class=""', $withBudget);
    }

    // ---------------------------------------------------------------
    // Converting an intention
    // ---------------------------------------------------------------

    public function test_converting_an_intention_prefills_the_form_and_converts_it_once(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-06 10:00:00');
        $intention = $this->insertIntention(self::HOLDER, 'Master conjoint', 'Un master avec Madrid.');
        $query = self::NEW + ['intention' => (string) $intention];

        $form = $this->get($query);
        $this->assertStatus(200, $form);
        $this->assertSee('value="Master conjoint"', $form);
        $this->assertSee('Un master avec Madrid.', $form);

        $response = $this->post($query, $this->minimal(['title' => 'Master conjoint', 'summary' => 'Un master avec Madrid.']));

        $this->assertRedirect('index.php?controller=project&action=index', $response);
        $project = $this->db->query("SELECT * FROM `project` WHERE `intention_id` = $intention")->fetch();
        $this->assertSame('Master conjoint', $project['title']);
        $this->assertSame('converted', $this->db->query("SELECT `status` FROM `intention` WHERE `id` = $intention")->fetchColumn());
        $history = $this->historyOf('intention_id', $intention);
        $this->assertSame('convert', $history[0]['action']);
        $this->assertSame('open', $history[0]['from_status']);
        $this->assertSame('converted', $history[0]['to_status']);
        $this->assertSame(1, count($this->auditOf('intention', 'status_change', $intention)));

        // A second conversion is refused, on the form and on the save.
        $this->assertStatus(409, $this->get($query));
        $this->assertStatus(409, $this->post($query, $this->minimal(['title' => 'Doublon'])));
        $this->assertSame(1, $this->countProjects());
    }

    public function test_an_abandoned_intention_cannot_be_converted(): void
    {
        $this->actAsHolder();
        $intention = $this->insertIntention(self::HOLDER, 'Abandonnée', 'x', 'abandoned');

        $this->assertStatus(409, $this->post(self::NEW + ['intention' => (string) $intention], $this->minimal()));
        $this->assertSame(0, $this->countProjects());
    }

    public function test_a_failed_form_does_not_convert_the_intention(): void
    {
        $this->actAsHolder();
        $intention = $this->insertIntention(self::HOLDER, 'Reste ouverte', 'x');

        $this->assertStatus(422, $this->post(self::NEW + ['intention' => (string) $intention], ['title' => '']));

        $this->assertSame('open', $this->db->query("SELECT `status` FROM `intention` WHERE `id` = $intention")->fetchColumn());
    }

    public function test_another_holders_intention_cannot_be_converted(): void
    {
        $this->actAsHolder();
        $other = $this->insertHolder('autre');
        $intention = $this->insertIntention($other, 'Privée', 'x');

        $this->assertStatus(403, $this->get(self::NEW + ['intention' => (string) $intention]));
        $this->assertStatus(403, $this->post(self::NEW + ['intention' => (string) $intention], $this->minimal()));
        $this->assertStatus(404, $this->get(self::NEW + ['intention' => '9999']));
        $this->assertSame(0, $this->countProjects());
        $this->assertSame('open', $this->db->query("SELECT `status` FROM `intention` WHERE `id` = $intention")->fetchColumn());
    }

    // ---------------------------------------------------------------
    // Listing and privacy
    // ---------------------------------------------------------------

    public function test_my_projects_lists_only_my_own(): void
    {
        $this->actAsHolder();
        $this->insertProject(self::HOLDER, 'Le mien');
        $this->insertProject($this->insertHolder('autre'), 'Celui des autres');

        $response = $this->get(self::INDEX);

        $this->assertSee('Le mien', $response);
        $this->assertDontSee('Celui des autres', $response);
    }

    public function test_archived_projects_are_hidden_unless_the_toggle_is_ticked(): void
    {
        $this->actAsHolder();
        $this->insertProject(self::HOLDER, 'Visible');
        $this->insertProject(self::HOLDER, 'Rangé', archived: true);

        $default = $this->get(self::INDEX);
        $this->assertSee('Visible', $default);
        $this->assertDontSee('Rangé', $default);

        $all = $this->get(self::INDEX + ['archived' => '1']);
        $this->assertSee('Rangé', $all);
    }

    public function test_another_holders_project_cannot_be_opened_or_edited(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject($this->insertHolder('autre'), 'Privé');

        $this->assertStatus(403, $this->get(self::EDIT + ['id' => (string) $id]));
        $this->assertStatus(403, $this->post(self::EDIT + ['id' => (string) $id], $this->minimal(['title' => 'Piraté'])));
        $this->assertSame('Privé', $this->db->query("SELECT `title` FROM `project` WHERE `id` = $id")->fetchColumn());
        $this->assertStatus(404, $this->get(self::EDIT + ['id' => '9999']));
    }

    // ---------------------------------------------------------------
    // Editing
    // ---------------------------------------------------------------

    public function test_a_draft_or_preparation_project_is_edited_freely(): void
    {
        $this->actAsHolder();
        foreach (['draft', 'preparation'] as $status) {
            $id = $this->insertProject(self::HOLDER, "Avant $status", status: $status);

            $form = $this->get(self::EDIT + ['id' => (string) $id]);
            $this->assertStatus(200, $form);
            $this->assertSee("value=\"Avant $status\"", $form);

            $response = $this->post(self::EDIT + ['id' => (string) $id], $this->minimal([
                'title' => "Après $status", 'scope' => 'international', 'program_id' => (string) self::ESTIMATE_PROGRAM,
                'estimated_budget' => '1200', 'currency' => 'DZD',
            ]));

            $this->assertRedirect('index.php?controller=project&action=index', $response);
            $row = $this->db->query("SELECT * FROM `project` WHERE `id` = $id")->fetch();
            $this->assertSame("Après $status", $row['title']);
            $this->assertSame('international', $row['scope']);
            $this->assertSame('1200.00', $row['estimated_budget']);
            $this->assertSame($status, $row['status']);
        }
    }

    public function test_an_edit_is_audit_logged_with_old_and_new_values(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Ancien titre');

        $this->post(self::EDIT + ['id' => (string) $id], $this->minimal(['title' => 'Nouveau titre']));

        $audit = $this->auditOf('project', 'update', $id);
        $this->assertSame(1, count($audit));
        $this->assertSame(['title' => 'Ancien titre'], json_decode($audit[0]['old_values'], true));
        $this->assertSame(['title' => 'Nouveau titre'], json_decode($audit[0]['new_values'], true));
    }

    public function test_editing_still_checks_the_form(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Intact');

        $this->assertStatus(422, $this->post(self::EDIT + ['id' => (string) $id], $this->minimal(['title' => ''])));
        $this->assertStatus(422, $this->post(self::EDIT + ['id' => (string) $id], $this->minimal(['program_id' => '1', 'call_id' => '3'])));
        $this->assertSame('Intact', $this->db->query("SELECT `title` FROM `project` WHERE `id` = $id")->fetchColumn());
    }

    public function test_a_submitted_project_is_no_longer_editable(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Soumis', status: 'submitted');

        $this->assertStatus(409, $this->get(self::EDIT + ['id' => (string) $id]));
        $this->assertStatus(409, $this->post(self::EDIT + ['id' => (string) $id], $this->minimal(['title' => 'Changé'])));
        $this->assertSame('Soumis', $this->db->query("SELECT `title` FROM `project` WHERE `id` = $id")->fetchColumn());
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function insertIntention(int $holderId, string $title, string $idea, string $status = 'open'): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `status`, `created_at`) VALUES (?, 1, ?, ?, ?, ?)'
        );
        $stmt->execute([$holderId, $title, $idea, $status, '2026-11-01 10:00:00']);
        return (int) $this->db->lastInsertId();
    }

    private function insertProject(int $holderId, string $title, string $status = 'draft', bool $archived = false): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `status`, `archived_at`, `created_at`)
             VALUES (?, 1, ?, \'national\', 1, ?, ?, ?)'
        );
        $stmt->execute([$holderId, $title, $status, $archived ? '2026-11-20 10:00:00' : null, '2026-11-01 10:00:00']);
        return (int) $this->db->lastInsertId();
    }

    private function insertHolder(string $username): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
             VALUES (?, ?, 'x', 'Autre porteur', 'holder', 1, 'active')"
        );
        $stmt->execute([$username, "$username@example.org"]);
        return (int) $this->db->lastInsertId();
    }

    private function countProjects(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `project`')->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    private function historyOf(string $parentColumn, int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM `status_history` WHERE `$parentColumn` = ? ORDER BY `id`");
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    private function auditOf(string $entity, string $action, int $id): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `audit_log` WHERE `entity_type` = ? AND `entity_id` = ? AND `action` = ?');
        $stmt->execute([$entity, $id, $action]);
        return $stmt->fetchAll();
    }
}
