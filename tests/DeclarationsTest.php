<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A holder declares where a project stands, with the day it happened, and reads the history as a timeline. */
final class DeclarationsTest extends TestCase
{
    private const SHOW = ['controller' => 'project', 'action' => 'show'];
    private const DECLARE = ['controller' => 'project', 'action' => 'declare'];

    /** Seeded: holder 2 ('user') belongs to institution 1 (ESI). */
    private const HOLDER = 2;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->clock->set('2026-12-10 09:00:00');
    }

    private function declare(int $id, string $to, array $more = []): \App\Core\Response
    {
        return $this->post(self::DECLARE + ['id' => (string) $id], ['status' => $to] + $more);
    }

    // ---------------------------------------------------------------
    // Allowed moves
    // ---------------------------------------------------------------

    public function test_forward_moves_work_and_may_skip_states(): void
    {
        $this->actAsHolder();
        $moves = [
            ['draft', 'preparation'], ['draft', 'submitted'], ['draft', 'evaluation'],
            ['preparation', 'submitted'], ['preparation', 'evaluation'], ['submitted', 'evaluation'],
        ];
        foreach ($moves as [$from, $to]) {
            $id = $this->insertProject(self::HOLDER, "$from vers $to", $from);

            $response = $this->declare($id, $to);

            $this->assertRedirect("index.php?controller=project&action=show&id=$id", $response);
            $this->assertSame($to, $this->statusOf($id), "$from -> $to");
        }
    }

    public function test_preparation_may_go_back_to_draft(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Retour', 'preparation');

        $this->assertStatus(302, $this->declare($id, 'draft'));

        $this->assertSame('draft', $this->statusOf($id));
    }

    // ---------------------------------------------------------------
    // Refused moves
    // ---------------------------------------------------------------

    public function test_every_other_backward_move_is_refused(): void
    {
        $this->actAsHolder();
        $moves = [['submitted', 'preparation'], ['submitted', 'draft'], ['evaluation', 'submitted'], ['evaluation', 'preparation'], ['evaluation', 'draft']];
        foreach ($moves as [$from, $to]) {
            $id = $this->insertProject(self::HOLDER, "$from vers $to", $from);

            $this->assertStatus(422, $this->declare($id, $to));

            $this->assertSame($from, $this->statusOf($id), "$from -> $to");
            $this->assertSame(0, count($this->historyOf($id)));
        }
    }

    public function test_staying_in_place_and_unknown_or_final_states_are_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Immobile', 'preparation');

        $this->assertStatus(422, $this->declare($id, 'preparation'));
        $this->assertStatus(422, $this->declare($id, 'accepted'));
        $this->assertStatus(422, $this->declare($id, 'refused'));
        $this->assertStatus(422, $this->declare($id, 'nonsense'));
        $empty = $this->post(self::DECLARE + ['id' => (string) $id], []);
        $this->assertStatus(422, $empty);
        $this->assertSee('Choisissez le nouvel état', $empty);
        $this->assertSame('preparation', $this->statusOf($id));
    }

    public function test_a_project_after_evaluation_cannot_be_declared_further(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Décidé', 'accepted');

        $this->assertStatus(422, $this->declare($id, 'evaluation'));
        $this->assertStatus(422, $this->declare($id, 'draft'));
        $this->assertSame('accepted', $this->statusOf($id));
    }

    // ---------------------------------------------------------------
    // Dates and history
    // ---------------------------------------------------------------

    public function test_the_event_date_is_today_by_default(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Aujourd\'hui', 'draft');

        $this->declare($id, 'preparation');

        $this->assertSame('2026-12-10', $this->historyOf($id)[0]['event_date']);
    }

    public function test_a_future_or_invalid_date_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Futur', 'draft');

        $this->assertStatus(422, $this->declare($id, 'preparation', ['event_date' => '2026-12-11']));
        $this->assertStatus(422, $this->declare($id, 'preparation', ['event_date' => '2027-06-01']));
        $this->assertStatus(422, $this->declare($id, 'preparation', ['event_date' => '2026-02-30']));
        $this->assertStatus(422, $this->declare($id, 'preparation', ['event_date' => 'hier']));

        $this->assertSame('draft', $this->statusOf($id));
        $this->assertSame(0, count($this->historyOf($id)));
        $this->assertStatus(302, $this->declare($id, 'preparation', ['event_date' => '2026-12-10']));
    }

    public function test_a_declaration_writes_a_history_row_and_an_audit_entry(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Tracé', 'draft');

        $this->declare($id, 'submitted', ['event_date' => '2026-12-03', 'comment' => ' Envoyé par la poste. ']);

        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('transition', $history[0]['action']);
        $this->assertSame('draft', $history[0]['from_status']);
        $this->assertSame('submitted', $history[0]['to_status']);
        $this->assertSame('2026-12-03', $history[0]['event_date']);
        $this->assertSame('2026-12-10 09:00:00', $history[0]['recorded_at']);
        $this->assertSame(self::HOLDER, (int) $history[0]['recorded_by']);
        $this->assertSame('Envoyé par la poste.', $history[0]['comment']);

        $stmt = $this->db->prepare("SELECT * FROM `audit_log` WHERE `entity_type` = 'project' AND `action` = 'status_change' AND `entity_id` = ?");
        $stmt->execute([$id]);
        $audit = $stmt->fetchAll();
        $this->assertSame(1, count($audit));
        $this->assertSame(['status' => 'draft'], json_decode($audit[0]['old_values'], true));
        $this->assertSame('submitted', json_decode($audit[0]['new_values'], true)['status']);
    }

    public function test_the_project_page_shows_the_timeline_in_order(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Chronologie', 'draft');
        $this->declare($id, 'preparation', ['event_date' => '2026-11-02', 'comment' => 'Équipe réunie']);
        $this->declare($id, 'submitted', ['event_date' => '2026-12-01']);

        $page = $this->get(self::SHOW + ['id' => (string) $id]);

        $this->assertStatus(200, $page);
        $this->assertSee('Équipe réunie', $page);
        $this->assertSee('02/11/2026', $page);
        $timeline = substr($page->body, strpos($page->body, 'Historique'));
        $this->assertTrue(strpos($timeline, '02/11/2026') < strpos($timeline, '01/12/2026'), 'the earlier event comes first');
    }

    public function test_a_comment_is_shown_as_text_and_html_in_it_is_escaped(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Commentaire', 'draft');
        $this->declare($id, 'preparation', ['comment' => 'Un <b>mot</b>']);

        $page = $this->get(self::SHOW + ['id' => (string) $id]);

        $this->assertSee('<div>Un &lt;b&gt;mot&lt;/b&gt;</div>', $page);
    }

    // ---------------------------------------------------------------
    // Access
    // ---------------------------------------------------------------

    public function test_another_holders_project_cannot_be_seen_or_declared(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject($this->insertHolder('autre'), 'Privé', 'draft');

        $this->assertStatus(403, $this->get(self::SHOW + ['id' => (string) $id]));
        $this->assertStatus(403, $this->declare($id, 'preparation'));
        $this->assertStatus(404, $this->get(self::SHOW + ['id' => '9999']));
        $this->assertStatus(404, $this->declare(9999, 'preparation'));
        $this->assertSame('draft', $this->statusOf($id));
    }

    public function test_declaring_needs_a_post_with_the_csrf_token(): void
    {
        $this->actAsHolder();
        $id = $this->insertProject(self::HOLDER, 'Lecture seule', 'draft');

        $this->assertStatus(405, $this->get(self::DECLARE + ['id' => (string) $id]));
        $this->assertSame('draft', $this->statusOf($id));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function statusOf(int $id): string
    {
        return (string) $this->db->query("SELECT `status` FROM `project` WHERE `id` = $id")->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    private function historyOf(int $id): array
    {
        return $this->db->query("SELECT * FROM `status_history` WHERE `project_id` = $id ORDER BY `id`")->fetchAll();
    }

    /** Every project has a program (3), which a submission needs. */
    private function insertProject(int $holderId, string $title, string $status): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`, `created_at`)
             VALUES (?, 1, ?, \'national\', 1, 3, ?, ?)'
        );
        $stmt->execute([$holderId, $title, $status, '2026-11-01 10:00:00']);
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
}
