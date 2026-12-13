<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A manager acts for the silent holders of their institution, sees who needs a nudge, and creates calls. */
final class ManagerStandInTest extends TestCase
{
    private const EDIT = ['controller' => 'project', 'action' => 'edit'];
    private const DECLARE = ['controller' => 'project', 'action' => 'declare'];
    private const DECIDE = ['controller' => 'project', 'action' => 'decide'];
    private const ARCHIVE = ['controller' => 'project', 'action' => 'archive'];
    private const UNARCHIVE = ['controller' => 'project', 'action' => 'unarchive'];
    private const SHOW = ['controller' => 'project', 'action' => 'show'];
    private const INTENTION_ARCHIVE = ['controller' => 'intention', 'action' => 'archive'];
    private const FOLLOWUP = ['controller' => 'manager', 'action' => 'followup'];
    private const CALL_NEW = ['controller' => 'call', 'action' => 'new'];

    /** Seeded: holder 2 and manager 3 belong to institution 1 (ESI); admin 1; superadmin 5. Institution 2 is USTHB. */
    private const HOLDER = 2;
    private const MANAGER = 3;
    private const FORM = ['title' => 'Nouveau titre', 'scope' => 'national', 'project_type_id' => '1'];

    private function actAsManager(): void
    {
        $this->actingAs(self::MANAGER, 'manager', 'manager', 1);
        $this->clock->set('2026-12-10 09:00:00');
    }

    // ---------------------------------------------------------------
    // Acting on a project of their own institution
    // ---------------------------------------------------------------

    public function test_a_manager_edits_a_project_of_their_institution_and_the_audit_log_names_them(): void
    {
        $this->actAsManager();
        $id = $this->insertProject('draft');

        $this->assertStatus(200, $this->get(self::EDIT + ['id' => (string) $id]));
        $response = $this->post(self::EDIT + ['id' => (string) $id], self::FORM);

        $this->assertRedirect('index.php?controller=project&action=show&id=' . $id, $response);
        $this->assertSame('Nouveau titre', $this->db->query("SELECT `title` FROM `project` WHERE `id` = $id")->fetchColumn());
        $audit = $this->db->query("SELECT * FROM `audit_log` WHERE `entity_type` = 'project' AND `entity_id` = $id AND `action` = 'update'")->fetch();
        $this->assertSame(self::MANAGER, (int) $audit['account_id']);
        $this->assertSame('manager', $audit['account_role']);
    }

    public function test_a_declaration_by_the_manager_puts_the_manager_in_the_history_and_the_audit_log(): void
    {
        $this->actAsManager();
        $id = $this->insertProject('draft');

        $response = $this->post(self::DECLARE + ['id' => (string) $id], ['status' => 'preparation', 'event_date' => '2026-12-09']);

        $this->assertStatus(302, $response);
        $history = $this->db->query("SELECT * FROM `status_history` WHERE `project_id` = $id AND `action` = 'transition'")->fetch();
        $this->assertSame(self::MANAGER, (int) $history['recorded_by']);
        $audit = $this->db->query("SELECT * FROM `audit_log` WHERE `entity_type` = 'project' AND `entity_id` = $id AND `action` = 'status_change'")->fetch();
        $this->assertSame(self::MANAGER, (int) $audit['account_id']);
    }

    public function test_a_manager_records_a_decision_and_archives_a_project_of_their_institution(): void
    {
        $this->actAsManager();
        $submitted = $this->insertProject('submitted');
        $draft = $this->insertProject('draft');

        $this->assertStatus(302, $this->post(self::DECIDE + ['id' => (string) $submitted], ['outcome' => 'accepted', 'decision_date' => '2026-12-09']));
        $this->assertSame('accepted', $this->db->query("SELECT `status` FROM `project` WHERE `id` = $submitted")->fetchColumn());
        $this->assertStatus(302, $this->post(self::ARCHIVE + ['id' => (string) $draft], ['causes' => ['3'], 'primary' => '3']));
        $this->assertTrue($this->db->query("SELECT `archived_at` FROM `project` WHERE `id` = $draft")->fetchColumn() !== null, 'Le projet devait être archivé.');
    }

    public function test_a_manager_is_refused_a_project_of_another_institution(): void
    {
        $this->actAsManager();
        $other = $this->insertProject('draft', $this->insertHolder(2), 2);

        $this->assertStatus(403, $this->get(self::SHOW + ['id' => (string) $other]));
        $this->assertStatus(403, $this->get(self::EDIT + ['id' => (string) $other]));
        $this->assertStatus(403, $this->post(self::EDIT + ['id' => (string) $other], self::FORM));
        $this->assertStatus(403, $this->post(self::DECLARE + ['id' => (string) $other], ['status' => 'preparation']));
        $this->assertStatus(403, $this->post(self::ARCHIVE + ['id' => (string) $other], []));
        $this->assertSame('Projet', $this->db->query("SELECT `title` FROM `project` WHERE `id` = $other")->fetchColumn());
    }

    public function test_a_manager_archives_an_intention_of_their_institution_but_not_another_ones(): void
    {
        $this->actAsManager();
        $own = $this->insertIntention(self::HOLDER, 1);
        $other = $this->insertIntention($this->insertHolder(2), 2);

        $this->assertStatus(302, $this->post(self::INTENTION_ARCHIVE + ['id' => (string) $own], []));
        $this->assertTrue($this->db->query("SELECT `archived_at` FROM `intention` WHERE `id` = $own")->fetchColumn() !== null, 'L\'intention devait être archivée.');
        $this->assertStatus(403, $this->post(self::INTENTION_ARCHIVE + ['id' => (string) $other], []));
    }

    public function test_a_manager_still_cannot_declare_projects_of_their_own(): void
    {
        $this->actAsManager();

        $this->assertStatus(403, $this->get(['controller' => 'project', 'action' => 'new']));
        $this->assertStatus(403, $this->get(['controller' => 'project', 'action' => 'index']));
    }

    // ---------------------------------------------------------------
    // Unarchiving
    // ---------------------------------------------------------------

    public function test_the_manager_the_admin_and_the_superadmin_can_unarchive_but_the_holder_cannot(): void
    {
        $id = $this->insertProject('draft', self::HOLDER, 1, true);

        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->assertStatus(403, $this->post(self::UNARCHIVE + ['id' => (string) $id], []));
        $this->assertTrue($this->db->query("SELECT `archived_at` FROM `project` WHERE `id` = $id")->fetchColumn() !== null, 'Le porteur ne peut pas désarchiver.');

        foreach ([[self::MANAGER, 'manager', 'manager', 1], [1, 'admin', 'admin', null], [5, 'devteam', 'superadmin', null]] as [$account, $name, $role, $institution]) {
            $this->db->exec("UPDATE `project` SET `archived_at` = '2026-11-20 10:00:00' WHERE `id` = $id");
            $this->actingAs($account, $name, $role, $institution);
            $this->assertStatus(302, $this->post(self::UNARCHIVE + ['id' => (string) $id], []));
            $this->assertSame(null, $this->db->query("SELECT `archived_at` FROM `project` WHERE `id` = $id")->fetchColumn(), "Désarchivage par $role.");
        }
    }

    public function test_a_manager_cannot_unarchive_another_institutions_project_and_the_button_follows_the_policy(): void
    {
        $other = $this->insertProject('draft', $this->insertHolder(2), 2, true);
        $own = $this->insertProject('draft', self::HOLDER, 1, true);

        $this->actAsManager();
        $this->assertStatus(403, $this->post(self::UNARCHIVE + ['id' => (string) $other], []));
        $this->assertSee('Désarchiver', $this->get(self::SHOW + ['id' => (string) $own]));

        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->assertDontSee('Désarchiver', $this->get(self::SHOW + ['id' => (string) $own]));
    }

    // ---------------------------------------------------------------
    // "Needs follow-up"
    // ---------------------------------------------------------------

    public function test_a_draft_quiet_for_longer_than_the_threshold_needs_follow_up(): void
    {
        $this->actAsManager();   // today: 2026-12-10, threshold 60 days
        $quiet = $this->insertProject('draft', updatedAt: '2026-10-10 10:00:00');   // 61 days
        $recent = $this->insertProject('preparation', updatedAt: '2026-10-11 10:00:00');   // 60 days: not longer than
        $quietPreparation = $this->insertProject('preparation', updatedAt: '2026-09-01 10:00:00');

        $page = $this->get(self::FOLLOWUP);

        $this->assertStatus(200, $page);
        $this->assertSame([$quiet, $quietPreparation], $this->listed($page, [$quiet, $recent, $quietPreparation]));
    }

    public function test_a_project_whose_call_deadline_passed_without_submission_needs_follow_up(): void
    {
        $this->actAsManager();
        $closed = $this->insertCall('2026-12-09');
        $today = $this->insertCall('2026-12-10');
        $noDeadline = $this->insertCall(null);
        $late = $this->insertProject('draft', callId: $closed);
        $stillOpen = $this->insertProject('draft', callId: $today);
        $never = $this->insertProject('preparation', callId: $noDeadline);
        $submittedInTime = $this->insertProject('submitted', callId: $closed, submittedAt: '2026-12-01');

        $this->assertSame([$late], $this->listed($this->get(self::FOLLOWUP), [$late, $stillOpen, $never, $submittedInTime]));
    }

    public function test_a_project_waiting_for_a_decision_longer_than_the_threshold_needs_follow_up(): void
    {
        $this->actAsManager();   // today: 2026-12-10, threshold 6 months
        $old = $this->insertProject('submitted', submittedAt: '2026-06-09');
        $oldInEvaluation = $this->insertProject('evaluation', submittedAt: '2026-01-15');
        $notYet = $this->insertProject('submitted', submittedAt: '2026-06-10');
        $decided = $this->insertProject('accepted', submittedAt: '2026-01-15');

        $this->assertSame([$old, $oldInEvaluation], $this->listed($this->get(self::FOLLOWUP), [$old, $oldInEvaluation, $notYet, $decided]));
    }

    public function test_the_list_uses_the_clock_and_the_thresholds_of_the_settings(): void
    {
        $this->actAsManager();
        $id = $this->insertProject('draft', updatedAt: '2026-11-20 10:00:00');
        $this->assertSame([], $this->listed($this->get(self::FOLLOWUP), [$id]));

        $this->clock->set('2027-01-30 09:00:00');   // 71 days later
        $this->assertSame([$id], $this->listed($this->get(self::FOLLOWUP), [$id]));

        $this->db->exec("UPDATE `setting` SET `value` = '90' WHERE `key` = 'followup_quiet_days'");
        $this->assertSame([], $this->listed($this->get(self::FOLLOWUP), [$id]));
    }

    public function test_the_list_leaves_out_archived_projects_and_other_institutions(): void
    {
        $this->actAsManager();
        $mine = $this->insertProject('draft', updatedAt: '2026-01-01 10:00:00');
        $archived = $this->insertProject('draft', updatedAt: '2026-01-01 10:00:00', archived: true);
        $other = $this->insertProject('draft', $this->insertHolder(2), 2, updatedAt: '2026-01-01 10:00:00');

        $this->assertSame([$mine], $this->listed($this->get(self::FOLLOWUP), [$mine, $archived, $other]));
    }

    public function test_only_a_manager_sees_the_follow_up_list(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->assertStatus(403, $this->get(self::FOLLOWUP));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(403, $this->get(self::FOLLOWUP));
    }

    // ---------------------------------------------------------------
    // Creating a call
    // ---------------------------------------------------------------

    public function test_a_manager_creates_a_call_with_its_creator_and_an_audit_entry(): void
    {
        $this->actAsManager();

        $this->assertStatus(200, $this->get(self::CALL_NEW));
        $response = $this->post(self::CALL_NEW, [
            'program_id' => '4', 'title' => 'PRFU 2028', 'year' => '2028', 'opens_at' => '2027-09-01', 'deadline' => '2027-11-30',
        ]);

        $this->assertRedirect('index.php?controller=call&action=open', $response);
        $call = $this->db->query("SELECT * FROM `call` WHERE `title` = 'PRFU 2028'")->fetch();
        $this->assertSame(4, (int) $call['program_id']);
        $this->assertSame(2028, (int) $call['year']);
        $this->assertSame('2027-09-01', $call['opens_at']);
        $this->assertSame('2027-11-30', $call['deadline']);
        $this->assertSame(self::MANAGER, (int) $call['created_by']);
        $audit = $this->db->query("SELECT * FROM `audit_log` WHERE `entity_type` = 'call' AND `entity_id` = {$call['id']} AND `action` = 'create'")->fetch();
        $this->assertSame(self::MANAGER, (int) $audit['account_id']);
    }

    public function test_a_call_may_have_no_deadline_and_no_opening_date(): void
    {
        $this->actAsManager();

        $this->assertStatus(302, $this->post(self::CALL_NEW, ['program_id' => '4', 'title' => 'Toujours ouvert', 'year' => '2027', 'opens_at' => '', 'deadline' => '']));

        $call = $this->db->query("SELECT * FROM `call` WHERE `title` = 'Toujours ouvert'")->fetch();
        $this->assertSame(null, $call['deadline']);
        $this->assertSame(null, $call['opens_at']);
    }

    public function test_a_call_with_mistakes_is_refused_and_creates_nothing(): void
    {
        $this->actAsManager();
        $good = ['program_id' => '4', 'title' => 'Appel', 'year' => '2027', 'opens_at' => '', 'deadline' => '2027-03-01'];
        $before = (int) $this->db->query('SELECT COUNT(*) FROM `call`')->fetchColumn();

        foreach ([
            ['title' => ''], ['title' => str_repeat('x', 256)], ['program_id' => ''], ['program_id' => '999'],
            ['year' => 'abc'], ['year' => '1899'], ['deadline' => '2027-02-30'], ['opens_at' => '2027-04-01'],
        ] as $mistake) {
            $this->assertStatus(422, $this->post(self::CALL_NEW, $mistake + $good));
        }
        $this->assertSame($before, (int) $this->db->query('SELECT COUNT(*) FROM `call`')->fetchColumn());
    }

    public function test_only_a_manager_creates_calls(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
        $this->assertStatus(403, $this->get(self::CALL_NEW));
        $this->assertStatus(403, $this->post(self::CALL_NEW, ['program_id' => '4', 'title' => 'Appel', 'year' => '2027']));
    }

    // ---------------------------------------------------------------

    /**
     * Which of $candidates the follow-up page lists, in $candidates' order.
     *
     * @param int[] $candidates project ids
     * @return int[]
     */
    private function listed(\App\Core\Response $page, array $candidates): array
    {
        return array_values(array_filter($candidates, fn(int $id) => str_contains($page->body, "action=show&amp;id=$id\"")));
    }

    private function insertHolder(int $institutionId): int
    {
        $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
             VALUES (?, ?, 'x', 'Autre porteur', 'holder', ?, 'active')"
        )->execute(["h$institutionId", "h$institutionId@example.org", $institutionId]);
        return (int) $this->db->lastInsertId();
    }

    private function insertProject(
        string $status, int $holderId = self::HOLDER, int $institutionId = 1, bool $archived = false,
        string $updatedAt = '2026-12-01 10:00:00', ?int $callId = null, ?string $submittedAt = null,
    ): int {
        $submittedAt ??= in_array($status, ['draft', 'preparation'], true) ? null : '2026-12-01';
        $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `call_id`, `status`, `submitted_at`, `archived_at`, `created_at`, `updated_at`)
             VALUES (?, ?, \'Projet\', \'national\', 1, 3, ?, ?, ?, ?, \'2026-01-01 10:00:00\', ?)'
        )->execute([$holderId, $institutionId, $callId, $status, $submittedAt, $archived ? '2026-11-20 10:00:00' : null, $updatedAt]);
        return (int) $this->db->lastInsertId();
    }

    private function insertIntention(int $holderId, int $institutionId): int
    {
        $this->db->prepare(
            'INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `created_at`) VALUES (?, ?, \'Idée\', \'Une idée\', \'2026-11-01 10:00:00\')'
        )->execute([$holderId, $institutionId]);
        return (int) $this->db->lastInsertId();
    }

    private function insertCall(?string $deadline): int
    {
        $this->db->prepare('INSERT INTO `call` (`program_id`, `title`, `year`, `deadline`) VALUES (3, \'Appel\', 2026, ?)')->execute([$deadline]);
        return (int) $this->db->lastInsertId();
    }
}
