<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** Declaring a submission freezes the project; a mistaken declaration can be cancelled while it is still "submitted". */
final class SubmissionTest extends TestCase
{
    private const NEW = ['controller' => 'project', 'action' => 'new'];
    private const EDIT = ['controller' => 'project', 'action' => 'edit'];
    private const SHOW = ['controller' => 'project', 'action' => 'show'];
    private const DECLARE = ['controller' => 'project', 'action' => 'declare'];
    private const CANCEL = ['controller' => 'project', 'action' => 'cancel'];

    /** Seeded: holder 2 ('user') belongs to institution 1; program 3 asks for a budget estimate. */
    private const HOLDER = 2;
    private const PROGRAM = 3;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->clock->set('2026-12-10 09:00:00');
    }

    // ---------------------------------------------------------------
    // Declaring a submission
    // ---------------------------------------------------------------

    public function test_a_submission_needs_a_program(): void
    {
        $this->actAsHolder();
        foreach (['draft', 'preparation'] as $from) {
            $id = $this->insertProject($from, null);

            $response = $this->post(self::DECLARE + ['id' => (string) $id], ['status' => 'submitted']);

            $this->assertStatus(422, $response);
            $this->assertSee('programme de financement', $response);
            $this->assertSame($from, $this->column($id, 'status'));
            $this->assertSame(0, count($this->historyOf($id)));
        }
    }

    public function test_skipping_straight_to_evaluation_also_needs_a_program(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('preparation', null);

        $this->assertStatus(422, $this->post(self::DECLARE + ['id' => (string) $id], ['status' => 'evaluation']));
        $this->assertSame('preparation', $this->column($id, 'status'));
    }

    public function test_declaring_a_submission_fills_the_submission_date_from_the_event_date(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('preparation', self::PROGRAM);

        $this->assertStatus(302, $this->post(self::DECLARE + ['id' => (string) $id], ['status' => 'submitted', 'event_date' => '2026-12-03']));

        $this->assertSame('submitted', $this->column($id, 'status'));
        $this->assertSame('2026-12-03', $this->column($id, 'submitted_at'));
    }

    public function test_the_page_asks_for_confirmation_before_declaring_a_submission(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('preparation', self::PROGRAM);

        $page = $this->get(self::SHOW + ['id' => (string) $id]);

        $this->assertSee('data-confirm="', $page);
        $this->assertSee('ne sera plus modifiable', $page);
        $this->assertSee('data-confirm-field="status"', $page);
        $this->assertSee('data-confirm-value="submitted evaluation"', $page);
        $this->assertSee('id="confirm-modal"', $page);
    }

    public function test_moving_from_submitted_to_evaluation_is_a_declaration_and_keeps_the_submission_date(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        $this->assertStatus(302, $this->post(self::DECLARE + ['id' => (string) $id], ['status' => 'evaluation', 'event_date' => '2026-12-09']));

        $this->assertSame('evaluation', $this->column($id, 'status'));
        $this->assertSame('2026-12-01', $this->column($id, 'submitted_at'));
    }

    // ---------------------------------------------------------------
    // Creating directly at "submitted"
    // ---------------------------------------------------------------

    public function test_a_project_can_be_created_directly_as_submitted_with_a_program(): void
    {
        $this->actAsHolder();

        $response = $this->post(self::NEW, $this->form(['title' => 'Déjà envoyé', 'status' => 'submitted', 'program_id' => (string) self::PROGRAM]));

        $this->assertStatus(302, $response);
        $id = (int) $this->db->query("SELECT `id` FROM `project` WHERE `title` = 'Déjà envoyé'")->fetchColumn();
        $this->assertSame('submitted', $this->column($id, 'status'));
        $this->assertSame('2026-12-10', $this->column($id, 'submitted_at'));
        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('create', $history[0]['action']);
        $this->assertSame('submitted', $history[0]['to_status']);
    }

    public function test_creating_as_submitted_without_a_program_is_refused(): void
    {
        $this->actAsHolder();

        $response = $this->post(self::NEW, $this->form(['title' => 'Sans programme', 'status' => 'submitted']));

        $this->assertStatus(422, $response);
        $this->assertSee('programme de financement', $response);
        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `project` WHERE `title` = 'Sans programme'")->fetchColumn());
    }

    public function test_a_project_cannot_be_created_after_submission(): void
    {
        $this->actAsHolder();

        $this->assertStatus(422, $this->post(self::NEW, $this->form(['title' => 'Évalué', 'status' => 'evaluation', 'program_id' => (string) self::PROGRAM])));
    }

    // ---------------------------------------------------------------
    // The lock
    // ---------------------------------------------------------------

    public function test_the_server_refuses_to_edit_a_project_once_it_is_submitted_or_later(): void
    {
        $this->actAsHolder();
        foreach (['submitted', 'evaluation'] as $status) {
            $id = $this->insertProject($status, self::PROGRAM, '2026-12-01');

            $this->assertStatus(409, $this->get(self::EDIT + ['id' => (string) $id]));
            $this->assertStatus(409, $this->post(self::EDIT + ['id' => (string) $id], $this->form(['title' => 'Changé', 'program_id' => '4'])));

            $this->assertSame('Projet', $this->column($id, 'title'));
            $this->assertSame((string) self::PROGRAM, $this->column($id, 'program_id'));
        }
    }

    // ---------------------------------------------------------------
    // Cancelling a declaration
    // ---------------------------------------------------------------

    public function test_cancelling_sends_the_project_back_to_preparation_and_stays_visible(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        $response = $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => ' Envoi fait par erreur. ']);

        $this->assertRedirect("index.php?controller=project&action=show&id=$id", $response);
        $this->assertSame('preparation', $this->column($id, 'status'));
        $this->assertSame(null, $this->column($id, 'submitted_at'));
        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('cancel_declaration', $history[0]['action']);
        $this->assertSame('submitted', $history[0]['from_status']);
        $this->assertSame('preparation', $history[0]['to_status']);
        $this->assertSame('Envoi fait par erreur.', $history[0]['comment']);
        $this->assertSame('2026-12-10', $history[0]['event_date']);

        $page = $this->get(self::SHOW + ['id' => (string) $id]);
        $this->assertSee('Déclaration annulée', $page);
        $this->assertSee('Envoi fait par erreur.', $page);
    }

    public function test_cancelling_is_audit_logged(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => 'Erreur']);

        $stmt = $this->db->prepare("SELECT * FROM `audit_log` WHERE `entity_type` = 'project' AND `action` = 'cancel_declaration' AND `entity_id` = ?");
        $stmt->execute([$id]);
        $audit = $stmt->fetchAll();
        $this->assertSame(1, count($audit));
        $this->assertSame('submitted', json_decode($audit[0]['old_values'], true)['status']);
        $this->assertSame('preparation', json_decode($audit[0]['new_values'], true)['status']);
    }

    public function test_cancelling_needs_a_reason(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        foreach (['', '   '] as $reason) {
            $response = $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => $reason]);

            $this->assertStatus(422, $response);
            $this->assertSee('motif', $response);
        }
        $this->assertSame('submitted', $this->column($id, 'status'));
        $this->assertSame('2026-12-01', $this->column($id, 'submitted_at'));
        $this->assertSame(0, count($this->historyOf($id)));
    }

    public function test_a_very_long_reason_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        $this->assertStatus(422, $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => str_repeat('a', 2001)]));
        $this->assertSame('submitted', $this->column($id, 'status'));
    }

    public function test_cancelling_is_refused_once_in_evaluation_or_before_submission(): void
    {
        $this->actAsHolder();
        foreach (['evaluation', 'preparation', 'draft', 'accepted'] as $status) {
            $id = $this->insertProject($status, self::PROGRAM, $status === 'draft' || $status === 'preparation' ? null : '2026-12-01');

            $this->assertStatus(422, $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => 'Erreur']));

            $this->assertSame($status, $this->column($id, 'status'));
            $this->assertSame(0, count($this->historyOf($id)));
        }
    }

    public function test_a_cancelled_project_is_editable_again(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');
        $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => 'Erreur']);

        $this->assertStatus(302, $this->post(self::EDIT + ['id' => (string) $id], $this->form(['title' => 'Corrigé', 'program_id' => (string) self::PROGRAM])));
        $this->assertSame('Corrigé', $this->column($id, 'title'));
    }

    public function test_the_cancel_button_opens_a_pop_up_only_on_a_submitted_project(): void
    {
        $this->actAsHolder();
        $submitted = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');
        $evaluation = $this->insertProject('evaluation', self::PROGRAM, '2026-12-01');

        $page = $this->get(self::SHOW + ['id' => (string) $submitted]);
        $this->assertSee('data-bs-target="#cancel-modal">Annuler la soumission</button>', $page);
        $this->assertSee('id="cancel-modal"', $page);
        $this->assertDontSee('data-open', $page);
        $this->assertDontSee('id="cancel-modal"', $this->get(self::SHOW + ['id' => (string) $evaluation]));
    }

    public function test_a_refused_cancellation_brings_the_pop_up_back_with_its_error(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');

        $response = $this->post(self::CANCEL + ['id' => (string) $id], ['reason' => '']);

        $this->assertStatus(422, $response);
        $this->assertSee('data-open="1"', $response);
        $this->assertSee('Indiquez le motif de l&#039;annulation.', $response);
    }

    public function test_only_the_holder_can_cancel_and_only_by_post(): void
    {
        $this->actAsHolder();
        $mine = $this->insertProject('submitted', self::PROGRAM, '2026-12-01');
        $other = $this->insertProject('submitted', self::PROGRAM, '2026-12-01', $this->insertHolder());

        $this->assertStatus(403, $this->post(self::CANCEL + ['id' => (string) $other], ['reason' => 'Erreur']));
        $this->assertStatus(404, $this->post(self::CANCEL + ['id' => '9999'], ['reason' => 'Erreur']));
        $this->assertStatus(405, $this->get(self::CANCEL + ['id' => (string) $mine]));
        $this->assertSame('submitted', $this->column($other, 'status'));
        $this->assertSame('submitted', $this->column($mine, 'status'));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function form(array $more = []): array
    {
        return $more + ['title' => 'Mon projet', 'scope' => 'national', 'project_type_id' => '1'];
    }

    private function column(int $id, string $column): ?string
    {
        $value = $this->db->query("SELECT `$column` FROM `project` WHERE `id` = $id")->fetchColumn();
        return $value === null ? null : (string) $value;
    }

    /** @return array<int, array<string, mixed>> */
    private function historyOf(int $id): array
    {
        return $this->db->query("SELECT * FROM `status_history` WHERE `project_id` = $id ORDER BY `id`")->fetchAll();
    }

    private function insertProject(string $status, ?int $programId, ?string $submittedAt = null, int $holderId = self::HOLDER): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`, `submitted_at`, `created_at`)
             VALUES (?, 1, \'Projet\', \'national\', 1, ?, ?, ?, ?)'
        );
        $stmt->execute([$holderId, $programId, $status, $submittedAt, '2026-11-01 10:00:00']);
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
