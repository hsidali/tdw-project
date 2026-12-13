<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** Decisions on submitted projects, failure causes, evaluator feedback and archiving. */
final class DecisionsTest extends TestCase
{
    private const DECIDE = ['controller' => 'project', 'action' => 'decide'];
    private const FEEDBACK = ['controller' => 'project', 'action' => 'feedback'];
    private const ARCHIVE = ['controller' => 'project', 'action' => 'archive'];
    private const UNARCHIVE = ['controller' => 'project', 'action' => 'unarchive'];
    private const SHOW = ['controller' => 'project', 'action' => 'show'];

    /** Seeded: holder 2 is in institution 1; causes 1, 2, 4, 5, 7 fit a refusal, 3 does not; 6 is refusal only; 7 is "Other". */
    private const HOLDER = 2;
    private const OTHER_CAUSE = 7;

    protected function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->clock->set('2026-12-10 09:00:00');
    }

    /** The manager of institution 1, who alone (with the admin roles) can unarchive. */
    private function actAsManager(): void
    {
        $this->actingAs(3, 'manager', 'manager', 1);
    }

    // ---------------------------------------------------------------
    // Record decision
    // ---------------------------------------------------------------

    public function test_the_decision_button_shows_only_on_submitted_and_evaluation_projects(): void
    {
        $this->actAsHolder();
        foreach (['draft' => false, 'preparation' => false, 'submitted' => true, 'evaluation' => true, 'accepted' => false, 'refused' => false] as $status => $shown) {
            $id = $this->insertProject($status);
            $page = $this->get(self::SHOW + ['id' => (string) $id]);
            $shown ? $this->assertSee('Enregistrer la décision', $page) : $this->assertDontSee('Enregistrer la décision', $page);
        }
    }

    public function test_a_decision_is_refused_from_a_draft_or_an_already_decided_project(): void
    {
        $this->actAsHolder();
        foreach (['draft', 'preparation', 'accepted', 'refused'] as $status) {
            $id = $this->insertProject($status);
            $this->assertStatus(409, $this->get(self::DECIDE + ['id' => (string) $id]));
            $this->assertStatus(409, $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => '2026-12-09']));
            $this->assertSame($status, $this->column($id, 'status'));
        }
    }

    public function test_accepting_sets_the_state_the_date_and_the_comment_and_writes_history_and_audit(): void
    {
        $this->actAsHolder();
        foreach (['submitted', 'evaluation'] as $from) {
            $id = $this->insertProject($from);

            $response = $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => '2026-12-08', 'comment' => 'Bravo']);

            $this->assertStatus(302, $response);
            $this->assertSame('accepted', $this->column($id, 'status'));
            $this->assertSame('2026-12-08', $this->column($id, 'decision_date'));
            $history = $this->historyOf($id);
            $this->assertSame(1, count($history));
            $this->assertSame($from, $history[0]['from_status']);
            $this->assertSame('accepted', $history[0]['to_status']);
            $this->assertSame('2026-12-08', $history[0]['event_date']);
            $this->assertSame('Bravo', $history[0]['comment']);
            $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `audit_log` WHERE `action` = 'status_change' AND `entity_type` = 'project' AND `entity_id` = $id")->fetchColumn());
        }
    }

    public function test_an_acceptance_takes_no_causes(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $response = $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => '2026-12-08', 'causes' => ['1'], 'primary' => '1']);

        $this->assertStatus(422, $response);
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_a_refusal_without_a_cause_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('evaluation');

        $response = $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'refused', 'decision_date' => '2026-12-08']);

        $this->assertStatus(422, $response);
        $this->assertSee('Choisissez au moins une cause de refus', $response);
        $this->assertSame('evaluation', $this->column($id, 'status'));
        $this->assertSame(0, $this->count('project_failure_cause', $id));
        $this->assertSame(0, count($this->historyOf($id)));
    }

    public function test_a_refusal_needs_exactly_one_primary_cause_among_those_chosen(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');
        $base = ['outcome' => 'refused', 'decision_date' => '2026-12-08', 'causes' => ['1', '2']];

        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], $base));
        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], $base + ['primary' => '4']));
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_a_refusal_refuses_a_cause_that_does_not_apply_to_refusals(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $response = $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'refused', 'decision_date' => '2026-12-08', 'causes' => ['3'], 'primary' => '3']);

        $this->assertStatus(422, $response);
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_the_other_cause_needs_its_text(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');
        $form = ['outcome' => 'refused', 'decision_date' => '2026-12-08', 'causes' => [(string) self::OTHER_CAUSE], 'primary' => (string) self::OTHER_CAUSE];

        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], $form));
        $this->assertStatus(302, $this->post(self::DECIDE + ['id' => (string) $id], $form + ['other_text' => 'Hors thématique']));

        $row = $this->db->query("SELECT * FROM `project_failure_cause` WHERE `project_id` = $id")->fetch();
        $this->assertSame('Hors thématique', $row['other_text']);
    }

    public function test_a_refusal_stores_its_causes_with_one_primary(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $response = $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'refused', 'decision_date' => '2026-12-08', 'causes' => ['1', '6'], 'primary' => '6']);

        $this->assertStatus(302, $response);
        $this->assertSame('refused', $this->column($id, 'status'));
        $rows = $this->db->query("SELECT `cause_id`, `is_primary`, `context` FROM `project_failure_cause` WHERE `project_id` = $id ORDER BY `cause_id`")->fetchAll();
        $this->assertSame(2, count($rows));
        $this->assertSame('refusal', $rows[0]['context']);
        $this->assertSame('0', (string) $rows[0]['is_primary']);
        $this->assertSame('1', (string) $rows[1]['is_primary']);
    }

    public function test_the_decision_date_cannot_be_in_the_future_or_invalid(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => '2026-12-11']));
        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => 'demain']));
        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'peut-être', 'decision_date' => '2026-12-08']));
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_only_the_holder_of_the_project_can_decide(): void
    {
        $this->actAsHolder();
        $other = $this->insertProject('submitted', $this->insertHolder());

        $this->assertStatus(403, $this->post(self::DECIDE + ['id' => (string) $other], ['outcome' => 'accepted', 'decision_date' => '2026-12-08']));
        $this->assertSame('submitted', $this->column($other, 'status'));
    }

    // ---------------------------------------------------------------
    // Evaluator feedback
    // ---------------------------------------------------------------

    public function test_feedback_can_be_recorded_in_the_decision_form(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $this->post(self::DECIDE + ['id' => (string) $id], [
            'outcome' => 'accepted', 'decision_date' => '2026-12-08', 'feedback_kind' => 'recommendation', 'feedback_body' => 'Ajouter un partenaire',
        ]);

        $rows = $this->db->query("SELECT * FROM `evaluation_feedback` WHERE `project_id` = $id")->fetchAll();
        $this->assertSame(1, count($rows));
        $this->assertSame('recommendation', $rows[0]['kind']);
        $this->assertSame('2026-12-08', $rows[0]['received_on']);
        $this->assertSame((string) self::HOLDER, (string) $rows[0]['recorded_by']);
    }

    public function test_feedback_can_be_added_afterwards_several_times(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('refused');

        $this->assertStatus(302, $this->post(self::FEEDBACK + ['id' => (string) $id], ['kind' => 'comment', 'body' => 'Dossier clair', 'received_on' => '2026-12-05']));
        $this->assertStatus(302, $this->post(self::FEEDBACK + ['id' => (string) $id], ['kind' => 'recommendation', 'body' => 'Revoir le budget', 'received_on' => '2026-12-06']));

        $this->assertSame(2, $this->count('evaluation_feedback', $id));
        $page = $this->get(self::SHOW + ['id' => (string) $id]);
        $this->assertSee('Dossier clair', $page);
        $this->assertSee('Revoir le budget', $page);
    }

    public function test_feedback_is_checked_and_not_taken_on_a_project_that_was_never_submitted(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('evaluation');
        $draft = $this->insertProject('draft');

        $this->assertStatus(422, $this->post(self::FEEDBACK + ['id' => (string) $id], ['kind' => 'comment', 'body' => '']));
        $this->assertStatus(422, $this->post(self::FEEDBACK + ['id' => (string) $id], ['kind' => 'avis', 'body' => 'x']));
        $this->assertStatus(422, $this->post(self::FEEDBACK + ['id' => (string) $id], ['kind' => 'comment', 'body' => 'x', 'received_on' => '2026-12-31']));
        $this->assertStatus(409, $this->post(self::FEEDBACK + ['id' => (string) $draft], ['kind' => 'comment', 'body' => 'x']));
        $this->assertSame(0, $this->count('evaluation_feedback', $id) + $this->count('evaluation_feedback', $draft));
    }

    // ---------------------------------------------------------------
    // Archiving
    // ---------------------------------------------------------------

    public function test_archiving_a_never_submitted_project_needs_a_non_submission_cause(): void
    {
        $this->actAsHolder();
        foreach (['draft', 'preparation'] as $status) {
            $id = $this->insertProject($status);

            $none = $this->post(self::ARCHIVE + ['id' => (string) $id], []);
            $wrongContext = $this->post(self::ARCHIVE + ['id' => (string) $id], ['causes' => ['6'], 'primary' => '6']);
            $noPrimary = $this->post(self::ARCHIVE + ['id' => (string) $id], ['causes' => ['3', '4']]);

            $this->assertStatus(422, $none);
            $this->assertSee('Choisissez au moins une cause pour archiver', $none);
            $this->assertStatus(422, $wrongContext);
            $this->assertStatus(422, $noPrimary);
            $this->assertSame(null, $this->column($id, 'archived_at'));
            $this->assertSame(0, count($this->historyOf($id)));
        }
    }

    public function test_archiving_a_never_submitted_project_with_causes_stores_them_and_logs_it(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');

        $response = $this->post(self::ARCHIVE + ['id' => (string) $id], ['causes' => ['3', '4'], 'primary' => '3']);

        $this->assertStatus(302, $response);
        $this->assertSame('2026-12-10 09:00:00', $this->column($id, 'archived_at'));
        $this->assertSame((string) self::HOLDER, $this->column($id, 'archived_by'));
        $this->assertSame('draft', $this->column($id, 'status'));
        $rows = $this->db->query("SELECT `context` FROM `project_failure_cause` WHERE `project_id` = $id")->fetchAll();
        $this->assertSame(2, count($rows));
        $this->assertSame('non_submission', $rows[0]['context']);
        $history = $this->historyOf($id);
        $this->assertSame('archive', $history[0]['action']);
        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `audit_log` WHERE `action` = 'archive' AND `entity_type` = 'project' AND `entity_id` = $id")->fetchColumn());
    }

    public function test_any_other_state_is_archived_without_a_cause(): void
    {
        $this->actAsHolder();
        foreach (['submitted', 'evaluation', 'accepted', 'refused'] as $status) {
            $id = $this->insertProject($status);

            $this->assertStatus(302, $this->post(self::ARCHIVE + ['id' => (string) $id], []));

            $this->assertSame('2026-12-10 09:00:00', $this->column($id, 'archived_at'));
            $this->assertSame($status, $this->column($id, 'status'));
            $this->assertSame(0, $this->count('project_failure_cause', $id));
            $this->assertSame('archive', $this->historyOf($id)[0]['action']);
        }
    }

    public function test_the_archive_page_asks_for_causes_only_for_a_never_submitted_project(): void
    {
        $this->actAsHolder();
        $draft = $this->insertProject('draft');
        $accepted = $this->insertProject('accepted');

        $this->assertSee('name="causes[]"', $this->get(self::ARCHIVE + ['id' => (string) $draft]));
        $this->assertRedirect('index.php?controller=project&action=show&id=' . $accepted, $this->get(self::ARCHIVE + ['id' => (string) $accepted]));
    }

    public function test_archiving_a_submitted_project_asks_for_confirmation_first(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('accepted');

        $page = $this->get(self::SHOW + ['id' => (string) $id]);

        $this->assertSee('data-confirm="Archiver ce projet ?', $page);
    }

    public function test_an_archived_project_can_be_unarchived_and_both_are_in_the_history(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('accepted');
        $this->post(self::ARCHIVE + ['id' => (string) $id], []);

        $this->assertStatus(409, $this->post(self::ARCHIVE + ['id' => (string) $id], []));
        $this->actAsManager();
        $this->assertStatus(302, $this->post(self::UNARCHIVE + ['id' => (string) $id], []));

        $this->assertSame(null, $this->column($id, 'archived_at'));
        $this->assertSame(null, $this->column($id, 'archived_by'));
        $this->assertSame(['archive', 'unarchive'], array_column($this->historyOf($id), 'action'));
        $this->assertStatus(409, $this->post(self::UNARCHIVE + ['id' => (string) $id], []));
    }

    public function test_archiving_again_after_an_unarchive_works_and_leaves_no_stale_causes(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('draft');
        $form = ['causes' => ['3'], 'primary' => '3'];
        $this->post(self::ARCHIVE + ['id' => (string) $id], $form);
        $this->actAsManager();
        $this->post(self::UNARCHIVE + ['id' => (string) $id], []);
        $this->actAsHolder();
        $this->assertSame(0, $this->count('project_failure_cause', $id));

        $this->assertStatus(302, $this->post(self::ARCHIVE + ['id' => (string) $id], $form));
        $this->assertSame(1, $this->count('project_failure_cause', $id));
    }

    public function test_a_decision_cannot_precede_the_submission_date(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted');

        $this->assertStatus(422, $this->post(self::DECIDE + ['id' => (string) $id], ['outcome' => 'accepted', 'decision_date' => '2026-11-30']));
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_an_archived_project_still_counts_in_the_list_with_the_toggle_and_keeps_its_row(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('refused');
        $this->post(self::ARCHIVE + ['id' => (string) $id], []);

        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `project` WHERE `id` = $id")->fetchColumn());
        $this->assertSee('Projet', $this->get(['controller' => 'project', 'action' => 'index', 'archived' => '1']));
    }

    public function test_only_the_holder_of_the_project_can_archive_it_and_only_by_post(): void
    {
        $this->actAsHolder();
        $other = $this->insertProject('accepted', $this->insertHolder());

        $this->assertStatus(403, $this->post(self::ARCHIVE + ['id' => (string) $other], []));
        $this->assertStatus(403, $this->post(self::UNARCHIVE + ['id' => (string) $other], []));
        $this->assertStatus(405, $this->get(self::UNARCHIVE + ['id' => (string) $other]));
        $this->assertSame(null, $this->column($other, 'archived_at'));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function column(int $id, string $column): ?string
    {
        $value = $this->db->query("SELECT `$column` FROM `project` WHERE `id` = $id")->fetchColumn();
        return $value === null ? null : (string) $value;
    }

    private function count(string $table, int $projectId): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM `$table` WHERE `project_id` = $projectId")->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    private function historyOf(int $id): array
    {
        return $this->db->query("SELECT * FROM `status_history` WHERE `project_id` = $id ORDER BY `id`")->fetchAll();
    }

    private function insertProject(string $status, int $holderId = self::HOLDER): int
    {
        $submitted = in_array($status, ['draft', 'preparation'], true) ? null : '2026-12-01';
        $stmt = $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`, `submitted_at`, `created_at`)
             VALUES (?, 1, \'Projet\', \'national\', 1, 3, ?, ?, \'2026-11-01 10:00:00\')'
        );
        $stmt->execute([$holderId, $status, $submitted]);
        return (int) $this->db->lastInsertId();
    }

    private function insertHolder(): int
    {
        $this->db->exec(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
             VALUES ('autre', 'autre@example.org', 'x', 'Autre porteur', 'holder', 1, 'active')"
        );
        return (int) $this->db->lastInsertId();
    }
}
