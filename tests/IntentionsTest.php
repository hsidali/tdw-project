<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** A holder declares intentions, sees only their own, abandons them with causes or archives them. */
final class IntentionsTest extends TestCase
{
    private const INDEX = ['controller' => 'intention', 'action' => 'index'];
    private const NEW = ['controller' => 'intention', 'action' => 'new'];
    private const ABANDON = ['controller' => 'intention', 'action' => 'abandon'];
    private const ARCHIVE = ['controller' => 'intention', 'action' => 'archive'];

    /** Seeded: holder 2 ('user') belongs to institution 1 (ESI). */
    private const HOLDER = 2;

    /** Seeded failure causes: 1 eligibility and 4 budget apply to abandoning, 7 is "Other", 5 does not apply. */
    private const ELIGIBILITY = 1;
    private const BUDGET = 4;
    private const SCIENTIFIC_QUALITY = 5;
    private const OTHER = 7;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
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
        $this->assertStatus(403, $this->get(self::INDEX));

        $this->actAsHolder();
        $this->assertStatus(200, $this->get(self::INDEX));
        $this->assertStatus(200, $this->get(self::NEW));
    }

    public function test_the_menu_links_a_holder_to_their_intentions_only(): void
    {
        $this->actAsHolder();
        $this->assertSee('controller=intention&amp;action=index', $this->get());

        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertDontSee('controller=intention', $this->get());
    }

    public function test_changes_need_a_post(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Mon idée');

        $this->assertStatus(405, $this->get(self::ARCHIVE + ['id' => (string) $id]));
        $this->assertSame(null, $this->column($id, 'archived_at'));
    }

    // ---------------------------------------------------------------
    // Creating
    // ---------------------------------------------------------------

    public function test_a_holder_declares_an_intention_with_just_a_title_and_an_idea(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-05 09:30:00');

        $response = $this->post(self::NEW, ['title' => 'Master conjoint en IA', 'idea' => 'Monter un master avec une université espagnole.']);

        $this->assertRedirect('index.php?controller=intention&action=index', $response);
        $row = $this->db->query("SELECT * FROM `intention` WHERE `title` = 'Master conjoint en IA'")->fetch();
        $this->assertSame(self::HOLDER, (int) $row['holder_id']);
        $this->assertSame(1, (int) $row['institution_id']);
        $this->assertSame('open', $row['status']);
        $this->assertSame('Monter un master avec une université espagnole.', $row['idea']);
        $this->assertSame(null, $row['scope']);
        $this->assertSame(null, $row['project_type_id']);
        $this->assertSame(null, $row['program_id']);
        $this->assertSame(null, $row['call_id']);
        $this->assertSame(null, $row['archived_at']);
        $this->assertSee('Master conjoint en IA', $this->get(self::INDEX));
    }

    public function test_the_optional_classification_is_kept(): void
    {
        $this->actAsHolder();

        // Call 3 belongs to program 3 (PHC Tassili): the program follows the call.
        $this->post(self::NEW, [
            'title' => 'Échange avec Lyon', 'idea' => 'Un doctorat en cotutelle.',
            'scope' => 'international', 'project_type_id' => '2', 'call_id' => '3',
        ]);

        $row = $this->db->query("SELECT * FROM `intention` WHERE `title` = 'Échange avec Lyon'")->fetch();
        $this->assertSame('international', $row['scope']);
        $this->assertSame(2, (int) $row['project_type_id']);
        $this->assertSame(3, (int) $row['call_id']);
        $this->assertSame(3, (int) $row['program_id']);
    }

    public function test_each_call_option_carries_its_program_for_the_filter(): void
    {
        $this->actAsHolder();

        $response = $this->get(self::NEW);

        $this->assertSee('<option value="3" data-program="3">', $response);
    }

    public function test_a_call_of_another_program_is_refused(): void
    {
        $this->actAsHolder();

        $response = $this->post(self::NEW, ['title' => 'Incohérent', 'idea' => 'x', 'program_id' => '1', 'call_id' => '3']);

        $this->assertStatus(422, $response);
        $this->assertSame(0, $this->countIntentions());
    }

    public function test_title_and_idea_are_required_and_the_typed_text_is_shown_again(): void
    {
        $this->actAsHolder();

        $noIdea = $this->post(self::NEW, ['title' => 'Titre seul', 'idea' => '  ']);
        $this->assertStatus(422, $noIdea);
        $this->assertSee('value="Titre seul"', $noIdea);

        $this->assertStatus(422, $this->post(self::NEW, ['title' => '', 'idea' => 'Une idée']));
        $this->assertSame(0, $this->countIntentions());
    }

    public function test_unknown_classification_values_are_refused(): void
    {
        $this->actAsHolder();

        $this->assertStatus(422, $this->post(self::NEW, ['title' => 'a', 'idea' => 'b', 'scope' => 'galactic']));
        $this->assertStatus(422, $this->post(self::NEW, ['title' => 'a', 'idea' => 'b', 'project_type_id' => '999']));
        $this->assertStatus(422, $this->post(self::NEW, ['title' => 'a', 'idea' => 'b', 'program_id' => '999']));
        $this->assertSame(0, $this->countIntentions());
    }

    public function test_creating_writes_a_history_row_and_an_audit_entry(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-05 09:30:00');

        $this->post(self::NEW, ['title' => 'Tracée', 'idea' => 'Une idée']);

        $id = (int) $this->db->query("SELECT `id` FROM `intention` WHERE `title` = 'Tracée'")->fetchColumn();
        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('create', $history[0]['action']);
        $this->assertSame('open', $history[0]['to_status']);
        $this->assertSame(self::HOLDER, (int) $history[0]['recorded_by']);
        $this->assertSame('2026-12-05', $history[0]['event_date']);
        $this->assertSame(null, $history[0]['project_id']);

        $audit = $this->auditOf('create', $id);
        $this->assertSame(1, count($audit));
        $this->assertSame(self::HOLDER, (int) $audit[0]['account_id']);
    }

    // ---------------------------------------------------------------
    // Listing and privacy
    // ---------------------------------------------------------------

    public function test_my_intentions_lists_only_my_own(): void
    {
        $this->actAsHolder();
        $this->insertIntention(self::HOLDER, 'La mienne');
        $other = $this->insertHolder('autre');
        $this->insertIntention($other, 'Celle des autres');

        $response = $this->get(self::INDEX);

        $this->assertSee('La mienne', $response);
        $this->assertDontSee('Celle des autres', $response);
    }

    public function test_archived_intentions_are_hidden_unless_the_toggle_is_ticked(): void
    {
        $this->actAsHolder();
        $this->insertIntention(self::HOLDER, 'Visible');
        $this->insertIntention(self::HOLDER, 'Rangée', archived: true);

        $default = $this->get(self::INDEX);
        $this->assertSee('Visible', $default);
        $this->assertDontSee('Rangée', $default);

        $all = $this->get(self::INDEX + ['archived' => '1']);
        $this->assertSee('Visible', $all);
        $this->assertSee('Rangée', $all);
    }

    public function test_another_holders_intention_cannot_be_abandoned_or_archived(): void
    {
        $this->actAsHolder();
        $other = $this->insertHolder('autre');
        $id = $this->insertIntention($other, 'Privée');

        $this->assertStatus(403, $this->get(self::ABANDON + ['id' => (string) $id]));
        $this->assertStatus(403, $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => [(string) self::BUDGET], 'primary' => (string) self::BUDGET]));
        $this->assertStatus(403, $this->post(self::ARCHIVE + ['id' => (string) $id]));

        $this->assertSame('open', $this->column($id, 'status'));
        $this->assertSame(null, $this->column($id, 'archived_at'));
        $this->assertSame(0, count($this->historyOf($id)));
    }

    public function test_an_unknown_intention_is_a_404(): void
    {
        $this->actAsHolder();

        $this->assertStatus(404, $this->get(self::ABANDON + ['id' => '9999']));
        $this->assertStatus(404, $this->post(self::ARCHIVE + ['id' => '9999']));
    }

    // ---------------------------------------------------------------
    // Abandoning
    // ---------------------------------------------------------------

    public function test_the_abandon_form_offers_only_the_causes_valid_for_abandonment(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'À voir');

        $response = $this->get(self::ABANDON + ['id' => (string) $id]);

        $this->assertStatus(200, $response);
        $this->assertSee('Manque de partenaires', $response);
        $this->assertDontSee('Qualité scientifique', $response);
    }

    public function test_abandoning_without_a_cause_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Sans cause');

        $response = $this->post(self::ABANDON + ['id' => (string) $id], ['note' => 'Plus le temps']);

        $this->assertStatus(422, $response);
        $this->assertSame('open', $this->column($id, 'status'));
        $this->assertSame(0, count($this->historyOf($id)));
        $this->assertSame(0, count($this->causesOf($id)));
        $this->assertSee('Plus le temps', $response);
    }

    public function test_abandoning_needs_exactly_one_primary_cause_among_the_chosen_ones(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Primaire');
        $causes = [(string) self::ELIGIBILITY, (string) self::BUDGET];

        $this->assertStatus(422, $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => $causes]));
        $this->assertStatus(422, $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => $causes, 'primary' => (string) self::OTHER]));
        $this->assertStatus(422, $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => $causes, 'primary' => ['1', '4']]));

        $this->assertSame('open', $this->column($id, 'status'));
        $this->assertSame(0, count($this->causesOf($id)));
    }

    public function test_a_cause_that_does_not_apply_to_abandonment_is_refused(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Mauvaise cause');

        $response = $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => [(string) self::SCIENTIFIC_QUALITY], 'primary' => (string) self::SCIENTIFIC_QUALITY]);

        $this->assertStatus(422, $response);
        $this->assertSame('open', $this->column($id, 'status'));

        $this->assertStatus(422, $this->post(self::ABANDON + ['id' => (string) $id], ['causes' => ['999'], 'primary' => '999']));
    }

    public function test_the_other_cause_needs_its_text(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Autre');

        $form = ['causes' => [(string) self::OTHER], 'primary' => (string) self::OTHER];
        $this->assertStatus(422, $this->post(self::ABANDON + ['id' => (string) $id], $form + ['other_text' => ' ']));
        $this->assertSame('open', $this->column($id, 'status'));

        $this->assertStatus(302, $this->post(self::ABANDON + ['id' => (string) $id], $form + ['other_text' => 'Départ à l\'étranger']));
        $causes = $this->causesOf($id);
        $this->assertSame('Départ à l\'étranger', $causes[0]['other_text']);
    }

    public function test_abandoning_with_causes_sets_the_status_and_writes_history_and_audit(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-06 14:00:00');
        $id = $this->insertIntention(self::HOLDER, 'À abandonner');

        $response = $this->post(self::ABANDON + ['id' => (string) $id], [
            'causes' => [(string) self::ELIGIBILITY, (string) self::BUDGET],
            'primary' => (string) self::BUDGET,
            'note' => 'Appel hors de portée',
        ]);

        $this->assertRedirect('index.php?controller=intention&action=index', $response);
        $this->assertSame('abandoned', $this->column($id, 'status'));
        $this->assertSame('2026-12-06 14:00:00', $this->column($id, 'abandoned_at'));
        $this->assertSame('Appel hors de portée', $this->column($id, 'abandon_note'));

        $causes = $this->causesOf($id);
        $this->assertSame(2, count($causes));
        $primaries = array_values(array_filter($causes, fn(array $c) => (int) $c['is_primary'] === 1));
        $this->assertSame(1, count($primaries));
        $this->assertSame(self::BUDGET, (int) $primaries[0]['cause_id']);

        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('abandon', $history[0]['action']);
        $this->assertSame('open', $history[0]['from_status']);
        $this->assertSame('abandoned', $history[0]['to_status']);
        $this->assertSame('2026-12-06', $history[0]['event_date']);
        $this->assertSame('Appel hors de portée', $history[0]['comment']);

        $this->assertSame(1, count($this->auditOf('status_change', $id)));
    }

    public function test_an_intention_can_only_be_abandoned_once(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Déjà fait', status: 'abandoned');

        $form = ['causes' => [(string) self::BUDGET], 'primary' => (string) self::BUDGET];
        $this->assertStatus(409, $this->get(self::ABANDON + ['id' => (string) $id]));
        $this->assertStatus(409, $this->post(self::ABANDON + ['id' => (string) $id], $form));
        $this->assertSame(0, count($this->historyOf($id)));
    }

    // ---------------------------------------------------------------
    // Archiving
    // ---------------------------------------------------------------

    public function test_archiving_needs_no_cause_and_writes_history_and_audit(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-07 08:15:00');
        $id = $this->insertIntention(self::HOLDER, 'À ranger');

        $response = $this->post(self::ARCHIVE + ['id' => (string) $id]);

        $this->assertRedirect('index.php?controller=intention&action=index', $response);
        $this->assertSame('2026-12-07 08:15:00', $this->column($id, 'archived_at'));
        $this->assertSame('open', $this->column($id, 'status'));
        $this->assertSame(0, count($this->causesOf($id)));

        $history = $this->historyOf($id);
        $this->assertSame(1, count($history));
        $this->assertSame('archive', $history[0]['action']);
        $this->assertSame('2026-12-07', $history[0]['event_date']);
        $this->assertSame(self::HOLDER, (int) $history[0]['recorded_by']);
        $this->assertSame(1, count($this->auditOf('archive', $id)));
        $this->assertDontSee('À ranger', $this->get(self::INDEX));
    }

    public function test_the_archive_button_asks_for_confirmation(): void
    {
        $this->actAsHolder();
        $this->insertIntention(self::HOLDER, 'À confirmer');

        $response = $this->get(self::INDEX);

        $this->assertSee('data-confirm="Archiver l&#039;intention « À confirmer » ?', $response);
        $this->assertSee('id="confirm-modal"', $response);
    }

    public function test_archiving_is_independent_of_abandoning(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Abandonnée puis rangée', status: 'abandoned');

        $this->post(self::ARCHIVE + ['id' => (string) $id]);

        $this->assertSame('abandoned', $this->column($id, 'status'));
        $this->assertTrue($this->column($id, 'archived_at') !== null, 'L\'intention devrait être archivée.');
    }

    public function test_an_archived_intention_cannot_be_archived_or_abandoned_again(): void
    {
        $this->actAsHolder();
        $id = $this->insertIntention(self::HOLDER, 'Déjà rangée', archived: true);

        $this->assertStatus(409, $this->post(self::ARCHIVE + ['id' => (string) $id]));
        $this->assertSame(0, count($this->historyOf($id)));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function insertIntention(int $holderId, string $title, string $status = 'open', bool $archived = false): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `status`, `archived_at`, `created_at`)
             VALUES (?, 1, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$holderId, $title, 'Une idée', $status, $archived ? '2026-11-20 10:00:00' : null, '2026-11-01 10:00:00']);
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

    private function column(int $id, string $column): mixed
    {
        $stmt = $this->db->prepare("SELECT `$column` FROM `intention` WHERE `id` = ?");
        $stmt->execute([$id]);
        return $stmt->fetchColumn();
    }

    private function countIntentions(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `intention`')->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    private function historyOf(int $intentionId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `status_history` WHERE `intention_id` = ? ORDER BY `id`');
        $stmt->execute([$intentionId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    private function causesOf(int $intentionId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM `intention_failure_cause` WHERE `intention_id` = ? ORDER BY `cause_id`');
        $stmt->execute([$intentionId]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    private function auditOf(string $action, int $intentionId): array
    {
        $stmt = $this->db->prepare("SELECT * FROM `audit_log` WHERE `entity_type` = 'intention' AND `entity_id` = ? AND `action` = ?");
        $stmt->execute([$intentionId, $action]);
        return $stmt->fetchAll();
    }
}
