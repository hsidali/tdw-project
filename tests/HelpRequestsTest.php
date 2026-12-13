<?php
declare(strict_types=1);

namespace Tests;

use PDOException;
use Tests\Support\TestCase;

/** A holder asks for help on an intention or a project and follows it; the institution's manager moves it forward. */
final class HelpRequestsTest extends TestCase
{
    private const NEW = ['controller' => 'help', 'action' => 'new'];
    private const INDEX = ['controller' => 'help', 'action' => 'index'];
    private const UPDATE = ['controller' => 'help', 'action' => 'update'];

    /** Seeded: holder 2 and manager 3 belong to institution 1; ministry 4. */
    private const HOLDER = 2;
    private const MANAGER = 3;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
    }

    private function actAsManager(): void
    {
        $this->actingAs(self::MANAGER, 'manager', 'manager', 1);
    }

    // ---------------------------------------------------------------
    // Creating
    // ---------------------------------------------------------------

    public function test_a_holder_asks_for_help_on_their_intention(): void
    {
        $this->actAsHolder();
        $this->clock->set('2026-12-05 09:30:00');
        $intention = $this->insertIntention();

        $response = $this->post(self::NEW + ['intention' => (string) $intention], ['help_need' => 'finding_partners', 'message' => 'Je cherche un partenaire espagnol.']);

        $this->assertRedirect('index.php?controller=intention&action=index', $response);
        $row = $this->onlyRequest();
        $this->assertSame($intention, (int) $row['intention_id']);
        $this->assertSame(null, $row['project_id']);
        $this->assertSame(self::HOLDER, (int) $row['holder_id']);
        $this->assertSame(1, (int) $row['institution_id']);
        $this->assertSame('finding_partners', $row['help_need']);
        $this->assertSame('open', $row['status']);
        $this->assertSame('2026-12-05 09:30:00', $row['created_at']);
        $this->assertSame(null, $row['closed_at']);
        $this->assertSame(1, count($this->auditOf('create', (int) $row['id'])));
    }

    public function test_a_holder_asks_for_help_on_their_project(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();

        $response = $this->post(self::NEW + ['project' => (string) $project], ['help_need' => 'budget', 'message' => 'Aide pour le budget.']);

        $this->assertRedirect('index.php?controller=project&action=show&id=' . $project, $response);
        $row = $this->onlyRequest();
        $this->assertSame($project, (int) $row['project_id']);
        $this->assertSame(null, $row['intention_id']);
    }

    public function test_the_status_is_seen_on_the_project_page_and_the_intention_list(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();
        $intention = $this->insertIntention();
        $this->insertRequest(null, $project, 'budget', 'contacted', 'Vu avec le service recherche.');
        $this->insertRequest($intention, null, 'finding_call', 'open');

        $page = $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $project]);
        $this->assertSee('Contactée', $page);
        $this->assertSee('Vu avec le service recherche.', $page);

        $list = $this->get(['controller' => 'intention', 'action' => 'index']);
        $this->assertSee('Trouver un appel', $list);
        $this->assertSee('Ouverte', $list);
    }

    public function test_the_form_is_checked(): void
    {
        $this->actAsHolder();
        $intention = $this->insertIntention();
        $query = self::NEW + ['intention' => (string) $intention];

        $this->assertStatus(422, $this->post($query, ['help_need' => 'nonsense', 'message' => 'Aide']));
        $this->assertStatus(422, $this->post($query, ['help_need' => 'other', 'message' => '   ']));
        $this->assertStatus(422, $this->post($query, ['help_need' => 'other', 'message' => str_repeat('x', 2001)]));
        $this->assertSame(0, $this->count());
    }

    public function test_a_request_has_exactly_one_parent(): void
    {
        $this->actAsHolder();
        $intention = $this->insertIntention();
        $project = $this->insertProject();
        $form = ['help_need' => 'other', 'message' => 'Aide'];

        $this->assertStatus(404, $this->post(self::NEW, $form));
        $this->assertStatus(404, $this->post(self::NEW + ['intention' => (string) $intention, 'project' => (string) $project], $form));
        $this->assertSame(0, $this->count());

        // The database refuses both too, whatever the code does.
        $this->assertTrue($this->insertFails(null, null), 'Une demande sans parent a été acceptée.');
        $this->assertTrue($this->insertFails($intention, $project), 'Une demande avec deux parents a été acceptée.');
    }

    public function test_a_holder_cannot_ask_on_another_holders_record(): void
    {
        $this->actAsHolder();
        $other = $this->insertHolder('autre');
        $theirIntention = $this->insertIntention($other);
        $theirProject = $this->insertProject($other);
        $form = ['help_need' => 'other', 'message' => 'Aide'];

        $this->assertStatus(403, $this->post(self::NEW + ['intention' => (string) $theirIntention], $form));
        $this->assertStatus(403, $this->post(self::NEW + ['project' => (string) $theirProject], $form));
        $this->assertSame(0, $this->count());
    }

    public function test_no_help_on_a_closed_intention_or_an_archived_project(): void
    {
        $this->actAsHolder();
        $form = ['help_need' => 'other', 'message' => 'Aide'];

        $abandoned = $this->insertIntention(self::HOLDER, 'abandoned');
        $archived = $this->insertProject(self::HOLDER, true);

        $this->assertStatus(409, $this->post(self::NEW + ['intention' => (string) $abandoned], $form));
        $this->assertStatus(409, $this->post(self::NEW + ['project' => (string) $archived], $form));
        $this->assertSame(0, $this->count());
    }

    public function test_only_a_holder_asks_for_help(): void
    {
        $intention = $this->insertIntention();
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::NEW + ['intention' => (string) $intention]));

        $this->actAsManager();
        $this->assertStatus(403, $this->get(self::NEW + ['intention' => (string) $intention]));
    }

    // ---------------------------------------------------------------
    // The manager
    // ---------------------------------------------------------------

    public function test_the_manager_sees_their_institutions_requests_filtered_by_status(): void
    {
        $this->actAsManager();
        $this->insertRequest($this->insertIntention(), null, 'budget', 'open', null, 'Ouverte-ici');
        $this->insertRequest(null, $this->insertProject(), 'other', 'closed', null, 'Close-ici');
        $this->insertRequest($this->insertIntention(self::HOLDER, 'open', 2), null, 'other', 'open', null, 'Autre-etablissement');

        $all = $this->get(self::INDEX);
        $this->assertSee('Ouverte-ici', $all);
        $this->assertSee('Close-ici', $all);
        $this->assertDontSee('Autre-etablissement', $all);

        $open = $this->get(self::INDEX + ['status' => 'open']);
        $this->assertSee('Ouverte-ici', $open);
        $this->assertDontSee('Close-ici', $open);
    }

    public function test_only_a_manager_reaches_the_list(): void
    {
        $this->actAsHolder();
        $this->assertStatus(403, $this->get(self::INDEX));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(403, $this->get(self::INDEX));
        $this->actAsManager();
        $this->assertStatus(200, $this->get(self::INDEX));
    }

    public function test_the_manager_marks_a_request_contacted_then_closed_with_a_note(): void
    {
        $this->actAsManager();
        $id = $this->insertRequest($this->insertIntention(), null, 'budget', 'open');

        $this->clock->set('2026-12-06 10:00:00');
        $this->assertRedirect('index.php?controller=help&action=index', $this->post(self::UPDATE + ['id' => (string) $id], ['status' => 'contacted', 'note' => '']));
        $row = $this->request($id);
        $this->assertSame('contacted', $row['status']);
        $this->assertSame(null, $row['handler_note']);
        $this->assertSame(null, $row['closed_at']);

        $this->clock->set('2026-12-07 11:00:00');
        $this->post(self::UPDATE + ['id' => (string) $id], ['status' => 'closed', 'note' => 'Aidé par le service recherche.']);
        $row = $this->request($id);
        $this->assertSame('closed', $row['status']);
        $this->assertSame('Aidé par le service recherche.', $row['handler_note']);
        $this->assertSame('2026-12-07 11:00:00', $row['closed_at']);
        $this->assertSame(2, count($this->auditOf('update', $id)));
    }

    public function test_a_closed_request_cannot_move_again_and_a_status_goes_forward_only(): void
    {
        $this->actAsManager();
        $closed = $this->insertRequest($this->insertIntention(), null, 'budget', 'closed');
        $contacted = $this->insertRequest($this->insertIntention(), null, 'budget', 'contacted');

        $this->assertStatus(409, $this->post(self::UPDATE + ['id' => (string) $closed], ['status' => 'contacted']));
        $this->assertStatus(409, $this->post(self::UPDATE + ['id' => (string) $contacted], ['status' => 'contacted']));
        $this->assertStatus(422, $this->post(self::UPDATE + ['id' => (string) $contacted], ['status' => 'open']));
        $this->assertSame('closed', $this->request($closed)['status']);
        $this->assertSame('contacted', $this->request($contacted)['status']);
    }

    public function test_a_manager_is_refused_another_institutions_request(): void
    {
        $this->actAsManager();
        $id = $this->insertRequest($this->insertIntention(self::HOLDER, 'open', 2), null, 'budget', 'open');

        $this->assertStatus(403, $this->post(self::UPDATE + ['id' => (string) $id], ['status' => 'closed', 'note' => 'x']));
        $this->assertSame('open', $this->request($id)['status']);
    }

    public function test_the_note_is_limited(): void
    {
        $this->actAsManager();
        $id = $this->insertRequest($this->insertIntention(), null, 'budget', 'open');

        $this->assertStatus(422, $this->post(self::UPDATE + ['id' => (string) $id], ['status' => 'closed', 'note' => str_repeat('x', 1001)]));
        $this->assertSame('open', $this->request($id)['status']);
    }

    public function test_changes_need_a_post(): void
    {
        $this->actAsManager();
        $id = $this->insertRequest($this->insertIntention(), null, 'budget', 'open');
        $this->assertStatus(405, $this->get(self::UPDATE + ['id' => (string) $id, 'status' => 'closed']));
    }

    public function test_the_menu_links_a_manager_to_the_list(): void
    {
        $this->actAsManager();
        $this->assertSee('controller=help&amp;action=index', $this->get());
        $this->actAsHolder();
        $this->assertDontSee('controller=help', $this->get());
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function insertIntention(int $holderId = self::HOLDER, string $status = 'open', int $institutionId = 1): int
    {
        $this->db->prepare(
            'INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `status`, `created_at`) VALUES (?, ?, \'Idée\', \'Une idée\', ?, \'2026-11-01 10:00:00\')'
        )->execute([$holderId, $institutionId, $status]);
        return (int) $this->db->lastInsertId();
    }

    private function insertProject(int $holderId = self::HOLDER, bool $archived = false): int
    {
        $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `status`, `archived_at`, `created_at`)
             VALUES (?, 1, \'Projet\', \'national\', 1, \'draft\', ?, \'2026-11-01 10:00:00\')'
        )->execute([$holderId, $archived ? '2026-11-20 10:00:00' : null]);
        return (int) $this->db->lastInsertId();
    }

    private function insertHolder(string $username): int
    {
        $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
             VALUES (?, ?, 'x', 'Autre porteur', 'holder', 1, 'active')"
        )->execute([$username, "$username@example.org"]);
        return (int) $this->db->lastInsertId();
    }

    /** Inserts a request directly; the intention's institution decides whose manager sees it. */
    private function insertRequest(?int $intention, ?int $project, string $need, string $status, ?string $note = null, string $message = 'Un message'): int
    {
        $institution = $intention !== null
            ? $this->db->query('SELECT `institution_id` FROM `intention` WHERE `id` = ' . $intention)->fetchColumn()
            : 1;
        $this->db->prepare(
            'INSERT INTO `help_request` (`intention_id`, `project_id`, `holder_id`, `institution_id`, `help_need`, `message`, `status`, `handler_note`, `created_at`)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'2026-11-02 10:00:00\')'
        )->execute([$intention, $project, self::HOLDER, $institution, $need, $message, $status, $note]);
        return (int) $this->db->lastInsertId();
    }

    private function insertFails(?int $intention, ?int $project): bool
    {
        try {
            $this->db->prepare(
                'INSERT INTO `help_request` (`intention_id`, `project_id`, `holder_id`, `institution_id`, `help_need`, `message`, `created_at`)
                 VALUES (?, ?, ?, 1, \'other\', \'m\', \'2026-11-02 10:00:00\')'
            )->execute([$intention, $project, self::HOLDER]);
            return false;
        } catch (PDOException) {
            return true;
        }
    }

    private function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM `help_request`')->fetchColumn();
    }

    /** @return array<string, mixed> */
    private function onlyRequest(): array
    {
        $this->assertSame(1, $this->count());
        return $this->db->query('SELECT * FROM `help_request`')->fetch();
    }

    /** @return array<string, mixed> */
    private function request(int $id): array
    {
        return $this->db->query('SELECT * FROM `help_request` WHERE `id` = ' . $id)->fetch();
    }

    /** @return array<int, array<string, mixed>> */
    private function auditOf(string $action, int $id): array
    {
        $stmt = $this->db->prepare("SELECT * FROM `audit_log` WHERE `entity_type` = 'help_request' AND `entity_id` = ? AND `action` = ?");
        $stmt->execute([$id, $action]);
        return $stmt->fetchAll();
    }
}
