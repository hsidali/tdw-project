<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/** The superadmin corrects a project's state after a mistake nobody else can undo; the dates and causes the statistics read follow. */
final class CorrectionsTest extends TestCase
{
    /** Seeded: holder 2 of institution 1, superadmin 5. Program 4 (PRFU). */
    private const SUPERADMIN = 5;
    private const REASON = 'Le porteur s\'est trompé de projet.';

    private function query(int $id): array
    {
        return ['controller' => 'correction', 'action' => 'new', 'id' => (string) $id];
    }

    private function correct(int $id, array $form): Response
    {
        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        return $this->post($this->query($id), $form + ['reason' => self::REASON]);
    }

    private function form(int $id): Response
    {
        $this->actingAs(self::SUPERADMIN, 'devteam', 'superadmin');
        return $this->get($this->query($id));
    }

    private function insertProject(array $values): int
    {
        $values += ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet témoin', 'scope' => 'national', 'project_type_id' => 1, 'program_id' => 4, 'created_at' => '2026-01-10 10:00:00'];
        $this->db->prepare(
            'INSERT INTO `project` (`' . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    private function refusedProject(array $values = []): int
    {
        $id = $this->insertProject($values + ['status' => 'refused', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01']);
        [$first] = $this->causes();
        $this->db->exec("INSERT INTO `project_failure_cause` (`project_id`, `cause_id`, `context`, `is_primary`) VALUES ($id, $first, 'refusal', 1)");
        return $id;
    }

    /** @return int[] the causes valid for a refusal, without the free-text one */
    private function causes(): array
    {
        return $this->db->query('SELECT `id` FROM `failure_cause` WHERE `applies_refusal` = 1 AND `is_other` = 0 AND `deleted_at` IS NULL ORDER BY `id`')->fetchAll(\PDO::FETCH_COLUMN);
    }

    /** @return array{0: string, 1: ?string, 2: ?string} the state and its two dates */
    private function state(int $id): array
    {
        return $this->db->query("SELECT `status`, `submitted_at`, `decision_date` FROM `project` WHERE `id` = $id")->fetch(\PDO::FETCH_NUM);
    }

    private function refusalCauses(int $id): array
    {
        return $this->db->query("SELECT `cause_id`, `is_primary` FROM `project_failure_cause` WHERE `project_id` = $id AND `context` = 'refusal' ORDER BY `cause_id`")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    // ---------------------------------------------------------------

    public function test_a_correction_changes_the_state_and_writes_a_history_row_and_an_audit_entry(): void
    {
        $id = $this->insertProject(['status' => 'accepted', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01']);

        $this->assertRedirect("index.php?controller=project&action=show&id=$id", $this->correct($id, ['status' => 'evaluation', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01']));

        // No decision any more: its date goes, and the holder can record the right one.
        $this->assertSame(['evaluation', '2026-03-01', null], $this->state($id));
        $history = $this->db->query("SELECT * FROM `status_history` WHERE `project_id` = $id")->fetchAll();
        $this->assertSame(1, count($history));
        $today = $this->clock->now()->format('Y-m-d');
        $this->assertSame(['correction', 'accepted', 'evaluation', $today, self::SUPERADMIN, self::REASON],
            [$history[0]['action'], $history[0]['from_status'], $history[0]['to_status'], $history[0]['event_date'], $history[0]['recorded_by'], $history[0]['comment']]);

        $entry = $this->db->query('SELECT * FROM `audit_log` ORDER BY `id` DESC LIMIT 1')->fetch();
        $this->assertSame([self::SUPERADMIN, 'superadmin', 'correction', 'project', $id], [$entry['account_id'], $entry['account_role'], $entry['action'], $entry['entity_type'], $entry['entity_id']]);
        $this->assertSame(['status' => 'accepted', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01', 'causes' => [], 'primary_cause' => null], json_decode($entry['old_values'], true));
        $this->assertSame(['status' => 'evaluation', 'submitted_at' => '2026-03-01', 'decision_date' => null, 'causes' => [], 'primary_cause' => null, 'reason' => self::REASON], json_decode($entry['new_values'], true));

        $page = $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $id]);
        $this->assertSee('Corrigé :', $page);
        $this->assertSee('trompé de projet', $page);
    }

    public function test_any_state_leads_to_any_other_without_the_usual_order(): void
    {
        $states = ['draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused'];
        $form = ['submitted_at' => '2026-04-01', 'decision_date' => '2026-07-01', 'causes' => [(string) $this->causes()[0]], 'primary' => (string) $this->causes()[0]];
        foreach ($states as $from) {
            foreach (array_diff($states, [$from]) as $to) {
                $id = $this->insertProject(['status' => $from]);
                $this->assertSame(302, $this->correct($id, $form + ['status' => $to])->status, "$from vers $to :");
                $submitted = in_array($to, ['draft', 'preparation'], true) ? null : '2026-04-01';
                $decided = in_array($to, ['accepted', 'refused'], true) ? '2026-07-01' : null;
                $this->assertSame([$to, $submitted, $decided], $this->state($id), "$from vers $to :");
            }
        }
    }

    public function test_the_refusal_causes_follow_the_state(): void
    {
        [$first, $second] = $this->causes();

        $reopened = $this->refusedProject();
        $this->correct($reopened, ['status' => 'draft']);
        $this->assertSame([], $this->refusalCauses($reopened), 'Plus de refus, plus de causes.');

        $refused = $this->insertProject(['status' => 'accepted', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01']);
        $dates = ['status' => 'refused', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01'];
        $this->assertSee('au moins une cause de refus', $this->correct($refused, $dates));
        $this->assertSame('accepted', $this->state($refused)[0]);
        $this->assertStatus(302, $this->correct($refused, $dates + ['causes' => [(string) $first, (string) $second], 'primary' => (string) $second]));
        $this->assertSame([$first => 0, $second => 1], $this->refusalCauses($refused));
    }

    public function test_the_dates_and_causes_of_the_current_state_can_be_corrected_too(): void
    {
        [$first, $second] = $this->causes();
        $id = $this->refusedProject();
        $same = ['status' => 'refused', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01', 'causes' => [(string) $first], 'primary' => (string) $first];

        $nothing = $this->correct($id, $same);
        $this->assertStatus(422, $nothing);
        $this->assertSee('Rien ne change', $nothing);

        $this->assertStatus(302, $this->correct($id, ['decision_date' => '2025-12-20', 'submitted_at' => '2025-03-01'] + $same));
        $this->assertSame(['refused', '2025-03-01', '2025-12-20'], $this->state($id));
        $this->assertStatus(302, $this->correct($id, ['decision_date' => '2025-12-20', 'submitted_at' => '2025-03-01', 'causes' => [(string) $second], 'primary' => (string) $second] + $same));
        $this->assertSame([$second => 1], $this->refusalCauses($id));
    }

    public function test_an_incomplete_correction_is_refused_and_changes_nothing(): void
    {
        $id = $this->insertProject(['status' => 'evaluation', 'submitted_at' => '2026-03-01']);
        $tomorrow = $this->clock->now()->modify('+1 day')->format('Y-m-d');
        $accepted = ['status' => 'accepted', 'submitted_at' => '2026-03-01', 'decision_date' => '2026-06-01'];
        foreach ([
            'motif de la correction' => ['reason' => '  '] + $accepted,
            '2000 caractères' => ['reason' => str_repeat('a', 2001)] + $accepted,
            'Choisissez l&#039;état' => ['status' => 'archived'] + $accepted,
            'date de soumission' => ['submitted_at' => ''] + $accepted,
            'date de la décision' => ['decision_date' => '2026-02-31'] + $accepted,
            'dans le futur' => ['decision_date' => $tomorrow] + $accepted,
            'ne peut pas précéder' => ['decision_date' => '2026-02-01'] + $accepted,
        ] as $message => $form) {
            $response = $this->correct($id, $form);
            $this->assertStatus(422, $response);
            $this->assertSee($message, $response);
        }
        $this->assertSame(['evaluation', '2026-03-01', null], $this->state($id));
        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `status_history` WHERE `project_id` = $id")->fetchColumn());
    }

    public function test_a_submission_still_needs_a_program(): void
    {
        $id = $this->insertProject(['status' => 'draft', 'program_id' => null]);
        $refused = $this->correct($id, ['status' => 'submitted', 'submitted_at' => '2026-03-01']);
        $this->assertStatus(422, $refused);
        $this->assertSee('programme de financement', $refused);
        $this->assertStatus(302, $this->correct($id, ['status' => 'preparation']));
    }

    public function test_an_archived_project_is_unarchived_first_and_an_unknown_one_is_not_found(): void
    {
        $id = $this->insertProject(['status' => 'draft', 'archived_at' => '2026-10-01 10:00:00']);
        foreach ([$this->form($id), $this->correct($id, ['status' => 'preparation'])] as $response) {
            $this->assertStatus(409, $response);
            $this->assertSee('désarchivez-le', $response);
        }
        $this->assertDontSee('controller=correction', $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $id]));
        $this->assertStatus(404, $this->form(999999));
    }

    public function test_the_form_starts_from_the_project_and_keeps_what_was_typed(): void
    {
        [$first] = $this->causes();
        $form = $this->form($this->refusedProject());
        foreach (['<option value="refused" selected>', 'value="2026-03-01"', 'value="2026-06-01"', "id=\"cause-$first\" value=\"$first\" checked", "id=\"primary-$first\" value=\"$first\" checked"] as $filled) {
            $this->assertSee($filled, $form);
        }

        $id = $this->insertProject(['status' => 'draft']);
        $again = $this->correct($id, ['status' => 'submitted', 'submitted_at' => '', 'reason' => 'Un motif tapé']);
        $this->assertSee('<option value="submitted" selected>', $again);
        $this->assertSee('Un motif tapé', $again);
    }

    public function test_the_statistics_follow_the_corrected_year(): void
    {
        $id = $this->insertProject(['status' => 'submitted', 'submitted_at' => '2025-03-01']);
        $submitted = function (string $year): int {
            $this->actingAs(4, 'ministry', 'ministry');
            return json_decode($this->get(['controller' => 'dashboard', 'action' => 'figures', 'year' => $year])->body, true)['submitted'];
        };
        $before = [$submitted('2025'), $submitted('2026')];

        $this->correct($id, ['status' => 'submitted', 'submitted_at' => '2026-03-01']);

        $this->assertSame([$before[0] - 1, $before[1] + 1], [$submitted('2025'), $submitted('2026')]);
    }

    public function test_the_holder_reads_the_correction_without_the_superadmins_name(): void
    {
        $id = $this->insertProject(['status' => 'submitted', 'submitted_at' => '2026-03-01']);
        $this->correct($id, ['status' => 'preparation']);

        $this->actingAs(2, 'user', 'holder', 1);
        $page = $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $id]);

        $this->assertSee('Corrigé :', $page);
        $this->assertSee('par Administration de la plateforme', $page);
    }

    public function test_a_correction_does_not_count_as_work_by_the_holder(): void
    {
        // The "À relancer" list reads updated_at: a project left alone since September stays in it.
        $id = $this->insertProject(['status' => 'submitted', 'submitted_at' => '2026-08-01', 'updated_at' => '2026-09-01 10:00:00']);

        $this->assertSame(302, $this->correct($id, ['status' => 'preparation'])->status);

        $this->assertSame('2026-09-01 10:00:00', $this->db->query("SELECT `updated_at` FROM `project` WHERE `id` = $id")->fetchColumn());
    }
}
