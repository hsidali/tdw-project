<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use PDO;
use Tests\Support\TestCase;

/** What a visitor gets without logging in: the open calls and explanations, never a statistic, a project, an intention, a partner or a person. */
final class PublicPagesTest extends TestCase
{
    /** Everything open to visitors. A new public route is added here on purpose: the tests below then read its page. */
    private const PUBLIC_ROUTES = ['home/index', 'home/how', 'call/open', 'auth/login', 'auth/signup', 'auth/confirm', 'logo/show'];

    public function test_only_the_known_routes_are_public(): void
    {
        $public = array_keys(array_filter($this->routes(), fn(array $route) => $route[3] === 'public'));

        $this->assertSame(self::PUBLIC_ROUTES, $public);
    }

    public function test_a_visitor_is_sent_to_the_login_page_by_every_other_route(): void
    {
        $this->declareWork();
        $checked = 0;
        foreach ($this->routes() as $route => [, , $methods]) {
            if (in_array($route, self::PUBLIC_ROUTES, true)) {
                continue;
            }
            [$controller, $action] = explode('/', $route);
            foreach ($methods as $method) {
                $response = $this->{strtolower($method)}(['controller' => $controller, 'action' => $action, 'id' => '900']);
                $this->assertSame([302, 'index.php?controller=auth&action=login', ''], [$response->status, $response->headers['Location'] ?? null, $response->body], "$method $route :");
                $checked++;
            }
        }
        $this->assertTrue($checked > 80, "Seulement $checked routes vérifiées.");
    }

    public function test_a_visitor_is_refused_the_logo_of_a_partner(): void
    {
        $this->declareWork();

        $this->assertStatus(403, $this->get(['controller' => 'logo', 'action' => 'show', 'kind' => 'partner', 'id' => '900']));
    }

    public function test_no_public_page_names_a_project_an_intention_a_partner_or_a_person(): void
    {
        $this->declareWork();
        $private = $this->db->query(
            'SELECT `title` FROM `project` UNION SELECT `title` FROM `intention` UNION SELECT `name` FROM `partner`
             UNION SELECT `full_name` FROM `account` UNION SELECT `email` FROM `account`'
        )->fetchAll(PDO::FETCH_COLUMN);
        foreach (['Projet confidentiel', 'Idée confidentielle', 'Partenaire confidentiel', 'Yasmine Témoin', 'Sorbonne Université', 'Amine Benali'] as $name) {
            $this->assertTrue(in_array($name, $private, true), "« $name » devrait être dans la base.");
        }

        foreach ($this->publicPages() as $page => $response) {
            foreach ($private as $name) {
                $shown = str_contains(html_entity_decode($response->body, ENT_QUOTES, 'UTF-8'), $name);
                $this->assertTrue(!$shown, "$page montre « $name ».");
            }
        }
    }

    /** A statistic, whatever its wording, would change with what it counts. */
    public function test_no_public_page_changes_with_what_was_declared(): void
    {
        $before = $this->publicPages();
        $this->declareWork();

        foreach ($this->publicPages() as $page => $response) {
            $this->assertTrue($before[$page]->body === $response->body, "$page dépend des projets, des intentions ou des partenaires.");
        }
    }

    // ---------------------------------------------------------------

    /** @return array<string, array{0: string, 1: string, 2: string[], 3: string}> */
    private function routes(): array
    {
        return require dirname(__DIR__) . '/app/routes.php';
    }

    /** @return array<string, Response> each page a visitor can open, the forms sent back with an error, and the error pages */
    private function publicPages(): array
    {
        $pages = [];
        foreach ([...self::PUBLIC_ROUTES, 'nulle/part', 'trash/restore'] as $route) { // unknown, and not a GET route
            [$controller, $action] = explode('/', $route);
            $pages[$route] = $this->get(['controller' => $controller, 'action' => $action]);
        }
        $pages['logo/show (partner)'] = $this->get(['controller' => 'logo', 'action' => 'show', 'kind' => 'partner', 'id' => '900']);
        // Without a token or an id, these two answer with an error.
        foreach (array_diff(self::PUBLIC_ROUTES, ['auth/confirm', 'logo/show']) as $route) {
            $this->assertStatus(200, $pages[$route]);
        }
        $pages['POST auth/login'] = $this->post(['controller' => 'auth', 'action' => 'login'], ['username' => 'user', 'password' => 'faux']);
        $this->assertSee('mot de passe incorrect', $pages['POST auth/login']);
        $pages['POST auth/signup'] = $this->post(['controller' => 'auth', 'action' => 'signup'],
            ['username' => 'user', 'email' => 'visiteur@example.dz', 'full_name' => 'Un Visiteur', 'password' => 'x', 'institution_id' => '1']);
        $this->assertStatus(422, $pages['POST auth/signup']);
        return $pages;
    }

    /**
     * One holder with an intention, a project, a partner on it and a help
     * request, all with the id 900; then a project in every other state, an
     * abandoned intention, and the partner in a country that had none, so
     * that any figure counted from them changes.
     */
    private function declareWork(): void
    {
        $this->db->exec("INSERT INTO `account` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`)
            VALUES (900, 'porteur900', 'temoin@example.dz', 'x', 'Yasmine Témoin', 'holder', 2, 'active')");
        $this->db->exec("INSERT INTO `intention` (`id`, `holder_id`, `institution_id`, `title`, `idea`) VALUES (900, 900, 2, 'Idée confidentielle', 'x')");
        $this->db->exec("INSERT INTO `project` (`id`, `holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `call_id`, `status`, `submitted_at`, `decision_date`)
            VALUES (900, 900, 2, 'Projet confidentiel', 'international', 1, 1, 1, 'accepted', '2026-10-01', '2026-11-01')");
        foreach (['draft' => null, 'preparation' => null, 'submitted' => '2026-10-01', 'evaluation' => '2026-10-01', 'refused' => '2026-10-01'] as $status => $submitted) {
            $this->db->prepare("INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `program_id`, `status`, `submitted_at`) VALUES (900, 2, ?, 'national', 1, 4, ?, ?)")
                ->execute(["Projet confidentiel $status", $status, $submitted]);
        }
        $this->db->exec("INSERT INTO `intention` (`holder_id`, `institution_id`, `title`, `idea`, `status`, `abandoned_at`) VALUES (900, 2, 'Idée abandonnée', 'x', 'abandoned', '2026-11-01 10:00:00')");
        $this->db->exec("INSERT INTO `country` (`id`, `iso2`, `name`, `continent`, `lat`, `lng`) SELECT 900, 'ZZ', 'Pays témoin', `continent`, 0, 0 FROM `country` WHERE `id` = 1");
        $this->db->exec("INSERT INTO `partner` (`id`, `name`, `normalized_name`, `country_id`, `city`, `type`) VALUES (900, 'Partenaire confidentiel', 'partenaire confidentiel', 900, 'Ville', 'university')");
        $this->db->exec("INSERT INTO `project_partner` (`project_id`, `partner_id`, `role`) VALUES (900, 900, 'partner')");
        $this->db->exec("INSERT INTO `help_request` (`intention_id`, `holder_id`, `institution_id`, `help_need`, `message`, `created_at`) VALUES (900, 900, 2, 'budget', 'x', '2026-11-01 10:00:00')");
    }
}
