<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The audit log, the Trash and the corrections belong to the superadmin alone: for everyone else they are refused, and never shown. */
final class SuperadminAccessTest extends TestCase
{
    private const LINKS = ['controller=audit&amp;', 'controller=trash&amp;', 'controller=correction&amp;'];

    /** Seeded accounts: id, username, role, institution. */
    private const OTHERS = [
        [1, 'admin', 'admin', null], [2, 'user', 'holder', 1], [3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null],
    ];

    /** @return array<int, array{0: string, 1: array<string, string>}> every route: method and query string */
    private function routes(): array
    {
        $this->db->exec("INSERT INTO `project` (`id`, `holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`) VALUES (900, 2, 1, 'Projet témoin', 'national', 1, 4, 'submitted')");
        return [
            ['get', ['controller' => 'audit', 'action' => 'index']],
            ['get', ['controller' => 'audit', 'action' => 'results']],
            ['get', ['controller' => 'trash', 'action' => 'index']],
            ['post', ['controller' => 'trash', 'action' => 'restore', 'table' => 'region', 'id' => '1']],
            ['get', ['controller' => 'correction', 'action' => 'new', 'id' => '900']],
            ['post', ['controller' => 'correction', 'action' => 'new', 'id' => '900']],
        ];
    }

    public function test_every_other_role_gets_403_on_every_route(): void
    {
        $routes = $this->routes();
        foreach (self::OTHERS as $account) {
            $this->actingAs(...$account);
            foreach ($routes as [$method, $query]) {
                $this->assertSame(403, $this->$method($query)->status, "$account[2], $method " . implode('/', $query) . ' :');
            }
        }
    }

    public function test_a_visitor_is_sent_to_the_login_page(): void
    {
        foreach ($this->routes() as [$method, $query]) {
            $this->assertRedirect('index.php?controller=auth&action=login', $this->$method($query));
        }
    }

    public function test_the_superadmin_has_the_two_pages_in_the_menu_and_the_correction_on_a_project_and_nobody_else_does(): void
    {
        $this->routes();
        $project = ['controller' => 'project', 'action' => 'show', 'id' => '900'];

        foreach (self::OTHERS as $account) {
            $this->actingAs(...$account);
            foreach ([$this->get(['controller' => 'call', 'action' => 'open']), $this->get($project)] as $page) {
                $this->assertStatus(200, $page);
                foreach (self::LINKS as $link) {
                    $this->assertDontSee($link, $page);
                }
            }
        }

        $this->actingAs(5, 'devteam', 'superadmin');
        $this->assertSee('controller=audit&amp;action=index', $this->get());
        $this->assertSee('controller=trash&amp;action=index', $this->get());
        $this->assertSee('controller=correction&amp;action=new&amp;id=900', $this->get($project));
    }
}
