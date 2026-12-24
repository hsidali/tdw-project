<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/**
 * A critical action asks "are you sure?" in a pop-up first. Critical means it
 * removes or hides something, takes away someone's access, or cannot be taken
 * back. A new route that changes data must be shown to ask here, or be added
 * to HARMLESS.
 */
final class ConfirmationsTest extends TestCase
{
    /** The routes that change data and need no pop-up: they create, edit, or give access back. */
    private const HARMLESS = [
        'auth/login', 'auth/signup', 'auth/logout', 'profile/edit', 'manager/settings', 'manager/approve', 'manager/reactivate',
        'intention/new', 'project/new', 'project/edit', 'project/feedback', 'project/partner_add', 'project/partner_create', 'project/upload',
        'help/new', 'call/new', 'admin/setting', 'account/new', 'account/activate', 'reference/new', 'reference/edit', 'reference/activate', 'logo/upload',
    ];

    /** Asks in a pop-up of its own, with the reason in it: see its test below. */
    private const OWN_POP_UP = ['project/cancel'];

    public function test_every_critical_action_asks_for_confirmation_first(): void
    {
        $routes = array_filter(require dirname(__DIR__) . '/app/routes.php', fn(array $route) => in_array('POST', $route[2], true));
        $pages = $this->pagesOfCriticalActions();
        $this->assertSame([], array_values(array_diff(array_keys($routes), self::HARMLESS, self::OWN_POP_UP, array_keys($pages))), 'Ni confirmée ici, ni dans HARMLESS.');

        foreach ($pages as $route => $open) {
            [$controller, $action] = explode('/', $route);
            $page = $open();
            preg_match_all('#<form method="post" action="[^"]*controller=' . $controller . '&amp;action=' . $action . '(?:&amp;[^"]*)?"[^>]*>#', $page->body, $forms);
            $this->assertTrue($forms[0] !== [], "$route : aucun formulaire sur la page.");
            foreach ($forms[0] as $form) {
                $this->assertTrue(str_contains($form, 'data-confirm="'), "$route : sans confirmation.");
            }
            $this->assertSame(1, substr_count($page->body, 'id="confirm-modal"'), "$route : une seule fenêtre de confirmation.");
        }
    }

    public function test_cancelling_a_submission_has_its_own_pop_up_which_asks_for_the_reason(): void
    {
        $page = $this->projectPage(['status' => 'submitted']);

        $this->assertTrue(preg_match('#id="cancel-modal".*<form method="post" action="[^"]*action=cancel&amp;[^"]*" class="modal-content"#s', $page->body) === 1, 'Le formulaire est dans la fenêtre.');
    }

    public function test_declaring_a_submission_or_an_evaluation_asks_and_a_preparation_does_not(): void
    {
        // From a draft, the evaluation can be declared directly: it locks the project just the same.
        $this->assertSee('data-confirm-field="status" data-confirm-value="submitted evaluation"', $this->projectPage(['status' => 'draft']));
        $submitted = $this->projectPage(['status' => 'submitted']);
        $this->assertSee('data-confirm-field="status" data-confirm-value="evaluation"', $submitted);
        $this->assertSee('ne pourra plus être annulée', $submitted);
    }

    public function test_only_closing_a_help_request_asks(): void
    {
        $this->assertSee('data-confirm-field="status" data-confirm-value="closed"', $this->helpPage());
    }

    public function test_unarchiving_says_when_the_causes_will_be_erased(): void
    {
        $archived = ['archived_at' => '2026-11-01 10:00:00'];
        $this->assertSee('seront effacées', $this->projectPage($archived + ['status' => 'draft'], 1, 'admin', 'admin', null));
        $this->assertDontSee('seront effacées', $this->projectPage($archived + ['status' => 'refused'], 1, 'admin', 'admin', null));
    }

    // ---------------------------------------------------------------

    /** @return array<string, \Closure(): Response> for each critical route, the page with its button */
    private function pagesOfCriticalActions(): array
    {
        $accounts = function (): Response {
            static $n = 0;
            $n++;
            $this->insert('account', ['username' => "attente$n", 'email' => "attente$n@example.dz", 'password_hash' => 'x', 'full_name' => 'Nom', 'role' => 'holder', 'institution_id' => 1, 'status' => 'pending_manager']);
            $this->actingAs(3, 'manager', 'manager', 1);
            return $this->get(['controller' => 'manager', 'action' => 'accounts']);
        };
        $admin = fn(string $controller, array $more = [], string $action = 'index') => function () use ($controller, $more, $action): Response {
            $this->actingAs(1, 'admin', 'admin');
            return $this->get(['controller' => $controller, 'action' => $action] + $more);
        };
        $holder = fn(string $controller, string $action, \Closure $id) => function () use ($controller, $action, $id): Response {
            $this->actingAs(2, 'user', 'holder', 1);
            return $this->get(['controller' => $controller, 'action' => $action, 'id' => (string) $id()]);
        };
        $superadmin = fn(string $controller, string $action, \Closure $query) => function () use ($controller, $action, $query): Response {
            $this->actingAs(5, 'devteam', 'superadmin');
            return $this->get(['controller' => $controller, 'action' => $action] + $query());
        };
        $intention = fn(): int => $this->insert('intention', ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Idée', 'idea' => 'x']);
        $other = function (): Response {
            $this->insertProject(['other_call_name' => 'PRFU 2028', 'program_id' => 4]);
            $this->actingAs(1, 'admin', 'admin');
            preg_match('/group=([0-9a-f]+)/', $this->get(['controller' => 'other', 'action' => 'index'])->body, $group);
            return $this->get(['controller' => 'other', 'action' => 'create', 'kind' => 'call', 'group' => $group[1]]);
        };

        return [
            'manager/reject'  => $accounts,
            'manager/suspend' => $accounts,
            'intention/abandon' => $holder('intention', 'abandon', $intention),
            'intention/archive' => $holder('intention', 'show', $intention),
            'project/declare' => fn() => $this->projectPage(['status' => 'preparation']),
            'project/decide'  => $holder('project', 'decide', fn() => $this->insertProject(['status' => 'submitted'])),
            'project/archive' => $holder('project', 'archive', fn() => $this->insertProject(['status' => 'draft'])),
            'project/unarchive' => fn() => $this->projectPage(['archived_at' => '2026-11-01 10:00:00'], 1, 'admin', 'admin', null),
            'project/partner_remove' => $holder('project', 'partners', function (): int {
                $id = $this->insertProject();
                $this->db->exec("INSERT INTO `project_partner` (`project_id`, `partner_id`, `role`) VALUES ($id, 7, 'partner')");
                return $id;
            }),
            'project/remove_document' => $holder('project', 'show', function (): int {
                $id = $this->insertProject(['status' => 'draft']);
                $this->insert('project_document', ['project_id' => $id, 'doc_type' => 'other', 'original_name' => 'a.pdf', 'stored_name' => str_repeat('a', 32), 'file_type' => 'application/pdf', 'size' => 1, 'uploaded_by' => 2, 'uploaded_at' => '2026-11-01 10:00:00']);
                return $id;
            }),
            'help/update'    => fn() => $this->helpPage(),
            'account/assign'  => $admin('account', ['id' => '3'], 'assign'),
            'account/suspend' => $admin('account'),
            'account/delete'  => $admin('account'),
            'merge/index'     => $admin('merge'),
            'other/create'    => $other,
            'other/link'      => $other,
            'reference/delete'     => $admin('reference', ['table' => 'type']),
            'reference/deactivate' => $admin('reference', ['table' => 'institution']),
            'trash/restore'  => $superadmin('trash', 'index', function (): array {
                $this->insert('region', ['code' => 'SUD', 'name' => 'Sud', 'deleted_at' => '2026-11-01 10:00:00', 'deleted_by' => 1]);
                return ['table' => 'region'];
            }),
            'correction/new' => $superadmin('correction', 'new', fn(): array => ['id' => (string) $this->insertProject()]),
        ];
    }

    private function projectPage(array $values, int $id = 2, string $username = 'user', string $role = 'holder', ?int $institution = 1): Response
    {
        $project = $this->insertProject($values);
        $this->actingAs($id, $username, $role, $institution);
        return $this->get(['controller' => 'project', 'action' => 'show', 'id' => (string) $project]);
    }

    private function helpPage(): Response
    {
        $this->insert('help_request', ['project_id' => $this->insertProject(), 'holder_id' => 2, 'institution_id' => 1, 'help_need' => 'budget', 'message' => 'x', 'created_at' => '2026-11-01 10:00:00']);
        $this->actingAs(3, 'manager', 'manager', 1);
        return $this->get(['controller' => 'help', 'action' => 'index']);
    }

    private function insertProject(array $values = []): int
    {
        return $this->insert('project', $values + ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet témoin', 'scope' => 'national', 'project_type_id' => 1, 'program_id' => 4]);
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }
}
