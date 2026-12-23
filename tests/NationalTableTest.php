<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/**
 * The national table of projects: who sees what, search and filters, the
 * default order, the two toggles and the pagination.
 * The clock stands at 2026-12-01 unless a test moves it.
 */
final class NationalTableTest extends TestCase
{
    private const PAGE = ['controller' => 'table', 'action' => 'index'];
    private const RESULTS = ['controller' => 'table', 'action' => 'results'];

    // ---------------------------------------------------------------
    // Who sees what
    // ---------------------------------------------------------------

    public function test_ministry_admin_and_superadmin_see_the_projects_of_every_institution(): void
    {
        $this->insertProject('Projet ESI');
        $this->insertProject('Projet USTHB', ['institution_id' => 2]);

        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin']] as $account) {
            $this->actingAs(...$account);
            $this->assertStatus(200, $this->get(self::PAGE));
            $this->assertTitles(['Projet ESI', 'Projet USTHB'], $this->get(self::RESULTS), sorted: true);
        }
    }

    public function test_a_holder_is_refused_and_a_visitor_goes_to_the_login_page(): void
    {
        foreach ([self::PAGE, self::RESULTS] as $route) {
            $this->assertStatus(302, $this->get($route));
        }
        $this->actingAs(2, 'user', 'holder', 1);
        foreach ([self::PAGE, self::RESULTS] as $route) {
            $this->assertStatus(403, $this->get($route));
        }
    }

    public function test_a_manager_sees_only_their_institution_whatever_the_request_says(): void
    {
        $this->insertProject('Projet ESI');
        $this->insertProject('Projet USTHB', ['institution_id' => 2]);
        $this->actingAs(3, 'manager', 'manager', 1);

        foreach ([[], ['institution' => '2'], ['region' => '2'], ['institution' => '', 'scope_institution' => '2']] as $tampered) {
            $this->assertTitles(['Projet ESI'], $this->get(self::RESULTS + $tampered));
            $this->assertDontSee('Projet USTHB', $this->get(self::PAGE + $tampered));
        }
    }

    public function test_each_row_opens_the_project_page(): void
    {
        $id = $this->insertProject('Projet ESI');
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSee("index.php?controller=project&amp;action=show&amp;id=$id", $this->get(self::RESULTS));
    }

    public function test_dates_are_written_day_month_year_and_do_not_wrap(): void
    {
        $this->insertProject('Décidé', ['status' => 'accepted', 'submitted_at' => '2026-02-05', 'decision_date' => '2026-09-01']);
        $this->actingAs(4, 'ministry', 'ministry');

        $results = $this->get(self::RESULTS);

        $this->assertSee('<span class="text-nowrap">05/02/2026</span>', $results);
        $this->assertSee('<span class="text-nowrap">01/09/2026</span>', $results);
    }

    // ---------------------------------------------------------------
    // Search and filters
    // ---------------------------------------------------------------

    public function test_search_finds_by_title_institution_holder_or_program_ignoring_case(): void
    {
        $holder = $this->insertAccount('Zohra Chercheuse', 2);
        $this->insertProject('Réseaux de capteurs');
        $this->insertProject('Autre sujet', ['institution_id' => 2, 'holder_id' => $holder]);
        $this->insertProject('Troisième', ['program_id' => 3, 'institution_id' => 3]);
        $this->actingAs(4, 'ministry', 'ministry');

        foreach ([
            'CAPTEURS' => ['Réseaux de capteurs'],
            'boumediene' => ['Autre sujet'],
            'usthb' => ['Autre sujet'],
            'zohra' => ['Autre sujet'],
            'tassili' => ['Troisième'],
            'hubert curien' => ['Troisième'],
            'introuvable' => [],
            '%' => [],
            '_' => [],
        ] as $q => $expected) {
            $this->assertTitles($expected, $this->get(self::RESULTS + ['q' => (string) $q]), sorted: true);
        }
    }

    public function test_each_filter_alone_narrows_the_table(): void
    {
        $this->insertProject('A');
        $this->insertProject('B', [
            'institution_id' => 7, 'scope' => 'international', 'project_type_id' => 3, 'program_id' => 1,
            'status' => 'accepted', 'submitted_at' => '2026-05-01', 'decision_date' => '2026-09-01',
        ]);
        $this->insertProject('C', ['status' => 'refused', 'submitted_at' => '2026-05-01', 'decision_date' => '2026-09-01']);
        $this->actingAs(4, 'ministry', 'ministry');

        foreach ([
            [['type' => '3'], ['B']],
            [['scope' => 'international'], ['B']],
            [['scope' => 'national'], ['A', 'C']],
            [['state' => 'draft'], ['A']],
            [['state' => 'accepted'], ['B']],
            [['region' => '2'], ['B']],
            [['institution' => '1'], ['A', 'C']],
            [['program' => '1'], ['B']],
            [['decision' => 'accepted'], ['B']],
            [['decision' => 'refused'], ['C']],
            // A value that means nothing is no filter at all.
            [['type' => 'x', 'state' => 'nimporte', 'decision' => 'peut-être', 'from' => '2026-13-45'], ['A', 'B', 'C']],
        ] as [$query, $expected]) {
            $this->assertTitles($expected, $this->get(self::RESULTS + $query), sorted: true);
        }
    }

    public function test_filters_and_search_combine(): void
    {
        $this->insertProject('Eau une', ['institution_id' => 7, 'scope' => 'international']);
        $this->insertProject('Eau deux', ['institution_id' => 7]);
        $this->insertProject('Eau trois', ['scope' => 'international']);
        $this->insertProject('Sable', ['institution_id' => 7, 'scope' => 'international']);
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertTitles(['Eau une'], $this->get(self::RESULTS + ['q' => 'eau', 'region' => '2', 'scope' => 'international']));
        $this->assertTitles([], $this->get(self::RESULTS + ['q' => 'eau', 'region' => '2', 'scope' => 'international', 'state' => 'refused']));
    }

    public function test_a_managers_filters_apply_inside_their_institution(): void
    {
        $this->insertProject('ESI national');
        $this->insertProject('ESI international', ['scope' => 'international']);
        $this->insertProject('USTHB international', ['institution_id' => 2, 'scope' => 'international']);
        $this->actingAs(3, 'manager', 'manager', 1);

        $this->assertTitles(['ESI international'], $this->get(self::RESULTS + ['scope' => 'international']));
        $this->assertTitles([], $this->get(self::RESULTS + ['q' => 'usthb']));
    }

    public function test_the_period_filter_uses_the_chosen_date(): void
    {
        $this->insertProject('Créé en mars', ['created_at' => '2026-03-15 23:30:00']);
        $this->insertProject('Soumis en mars', ['created_at' => '2026-01-10 09:00:00', 'status' => 'submitted', 'submitted_at' => '2026-03-15']);
        $this->insertProject('Décidé en mars', [
            'created_at' => '2026-01-10 09:00:00', 'status' => 'accepted', 'submitted_at' => '2026-02-01', 'decision_date' => '2026-03-15',
        ]);
        $this->actingAs(4, 'ministry', 'ministry');
        $march = ['from' => '2026-03-01', 'to' => '2026-03-15'];

        // Created is the default date; both ends of the period are included.
        $this->assertTitles(['Créé en mars'], $this->get(self::RESULTS + $march));
        $this->assertTitles(['Créé en mars'], $this->get(self::RESULTS + $march + ['date' => 'created']));
        $this->assertTitles(['Soumis en mars'], $this->get(self::RESULTS + $march + ['date' => 'submitted']));
        $this->assertTitles(['Décidé en mars'], $this->get(self::RESULTS + $march + ['date' => 'decided']));
        // One end only.
        $this->assertTitles([], $this->get(self::RESULTS + ['from' => '2026-03-16']));
        $this->assertTitles(['Décidé en mars', 'Soumis en mars'], $this->get(self::RESULTS + ['to' => '2026-01-31']), sorted: true);
    }

    public function test_logically_deleted_reference_data_is_not_offered_as_a_filter_value(): void
    {
        $this->db->exec("INSERT INTO `region` (`id`, `code`, `name`, `deleted_at`) VALUES (50, 'X', 'Région effacée', '2026-01-01')");
        $this->db->exec("INSERT INTO `project_type` (`id`, `label`, `deleted_at`) VALUES (50, 'Type effacé', '2026-01-01')");
        $this->db->exec("UPDATE `funding_program` SET `deleted_at` = '2026-01-01' WHERE `id` = 3");
        $this->db->exec("UPDATE `institution` SET `deleted_at` = '2026-01-01' WHERE `id` = 3");
        $this->actingAs(4, 'ministry', 'ministry');

        $page = $this->get(self::PAGE);

        foreach (['name="type"', 'name="scope"', 'name="state"', 'name="region"', 'name="institution"', 'name="program"', 'name="decision"', 'name="date"', 'name="from"', 'name="to"', 'name="q"', '>USTHB<', '>Centre<', '>Recherche<', '>KA171<'] as $offered) {
            $this->assertSee($offered, $page);
        }
        foreach (['Région effacée', 'Type effacé', '>PHC Tassili<', '>ENP<'] as $gone) {
            $this->assertDontSee($gone, $page);
        }
    }

    public function test_a_manager_is_not_offered_the_institution_and_region_filters(): void
    {
        $this->actingAs(3, 'manager', 'manager', 1);

        $page = $this->get(self::PAGE);

        $this->assertSee('name="program"', $page);
        $this->assertDontSee('name="institution"', $page);
        $this->assertDontSee('name="region"', $page);
    }

    // ---------------------------------------------------------------
    // Default order, previous years' closed calls, archived projects
    // ---------------------------------------------------------------

    public function test_open_calls_come_first_by_deadline_then_the_current_year(): void
    {
        $this->insertCurrentAndOldProjects();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertTitles([
            'Appel KA171 ouvert', 'Appel Tassili ouvert', 'Appel sans date limite',
            // Then this year's, latest activity first.
            'Sans appel cette année', 'Appel clos cette année',
        ], $this->get(self::RESULTS));
    }

    public function test_previous_years_closed_calls_appear_last_and_only_when_asked(): void
    {
        $this->insertCurrentAndOldProjects();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertTitles([
            'Appel KA171 ouvert', 'Appel Tassili ouvert', 'Appel sans date limite',
            'Sans appel cette année', 'Appel clos cette année',
            'Appel clos avant', 'Sans appel avant',
        ], $this->get(self::RESULTS + ['previous' => '1']));
        $this->assertSee('name="previous"', $this->get(self::PAGE));
    }

    public function test_the_order_follows_the_clock(): void
    {
        $this->insertCurrentAndOldProjects();
        $this->actingAs(4, 'ministry', 'ministry');

        // The deadline day itself is still open.
        $this->clock->set('2027-02-25 23:00:00');
        $this->assertTitles(['Appel KA171 ouvert', 'Appel Tassili ouvert', 'Appel sans date limite'], $this->get(self::RESULTS));

        // The next day it is closed, this year's; last year's project without a call is no longer current.
        $this->clock->set('2027-02-26 08:00:00');
        $this->assertTitles(['Appel Tassili ouvert', 'Appel sans date limite', 'Appel KA171 ouvert'], $this->get(self::RESULTS));
    }

    public function test_a_project_without_a_call_is_current_when_any_of_its_events_is_this_year(): void
    {
        $old = ['created_at' => '2025-03-01 10:00:00'];
        $this->insertProject('Rien depuis', $old);
        $this->insertProject('Soumis cette année', $old + ['status' => 'submitted', 'submitted_at' => '2026-02-01']);
        $this->insertProject('Décidé cette année', $old + ['status' => 'refused', 'submitted_at' => '2025-05-01', 'decision_date' => '2026-03-01']);
        $declared = $this->insertProject('Préparé cette année', $old + ['status' => 'preparation']);
        $archivedOnly = $this->insertProject('Seulement archivé puis désarchivé', $old);
        $history = $this->db->prepare(
            "INSERT INTO `status_history` (`project_id`, `action`, `event_date`, `recorded_at`, `recorded_by`) VALUES (?, ?, '2026-04-01', '2026-04-01 10:00:00', 2)"
        );
        $history->execute([$declared, 'transition']);
        $history->execute([$archivedOnly, 'unarchive']);
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertTitles(['Préparé cette année', 'Décidé cette année', 'Soumis cette année'], $this->get(self::RESULTS));
    }

    public function test_archived_projects_are_shown_only_when_the_toggle_is_ticked(): void
    {
        $this->insertProject('Actif');
        $this->insertProject('Rangé', ['archived_at' => '2026-11-20 10:00:00']);
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertTitles(['Actif'], $this->get(self::RESULTS));
        $this->assertTitles(['Actif', 'Rangé'], $this->get(self::RESULTS + ['archived' => '1']), sorted: true);
        $this->assertSee('name="archived"', $this->get(self::PAGE));
    }

    // ---------------------------------------------------------------
    // Pagination
    // ---------------------------------------------------------------

    public function test_the_table_is_cut_into_pages_of_ten_and_page_links_keep_the_filters(): void
    {
        for ($i = 1; $i <= 23; $i++) {
            $this->insertProject(sprintf('Eau %02d', $i), ['scope' => 'international']);
        }
        $this->insertProject('Sable');
        $this->actingAs(4, 'ministry', 'ministry');
        $filters = ['q' => 'eau', 'scope' => 'international'];
        // Same group and same day: the last created comes first.
        $names = fn(int $from, int $to) => array_map(fn(int $i) => sprintf('Eau %02d', $i), range($from, $to));

        $first = $this->get(self::RESULTS + $filters);
        $this->assertTitles($names(23, 14), $first);
        $this->assertSee('23 projets', $first);
        $this->assertSee('href="index.php?controller=table&amp;action=index&amp;q=eau&amp;scope=international&amp;page=2"', $first);
        $this->assertTitles($names(13, 4), $this->get(self::RESULTS + $filters + ['page' => '2']));
        $this->assertTitles($names(3, 1), $this->get(self::RESULTS + $filters + ['page' => '3']));
        // A page that does not exist shows the nearest one.
        $this->assertTitles($names(3, 1), $this->get(self::RESULTS + $filters + ['page' => '99']));
        $this->assertTitles($names(23, 14), $this->get(self::RESULTS + $filters + ['page' => '-1']));
        $this->assertTitles($names(13, 4), $this->get(self::PAGE + $filters + ['page' => '2']));
    }

    public function test_one_page_of_results_has_no_page_links(): void
    {
        $this->insertProject('Seul');
        $this->actingAs(4, 'ministry', 'ministry');

        $results = $this->get(self::RESULTS);

        $this->assertSee('1 projet', $results);
        $this->assertDontSee('class="pagination', $results);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /** The titles of the rows shown, in the order shown. */
    private function titles(Response $response): array
    {
        preg_match_all('/<a href="index\.php\?controller=project&amp;action=show&amp;id=\d+">([^<]*)<\/a>/', $response->body, $m);
        return array_map(fn(string $t) => html_entity_decode($t, ENT_QUOTES, 'UTF-8'), $m[1]);
    }

    private function assertTitles(array $expected, Response $response, bool $sorted = false): void
    {
        $this->assertStatus(200, $response);
        $actual = $this->titles($response);
        if ($sorted) {
            sort($actual);
            sort($expected);
        }
        $this->assertSame($expected, $actual, 'Projets affichés.');
    }

    /** A project of holder 2 (ESI) created this year, unless $over says otherwise. */
    private function insertProject(string $title, array $over = []): int
    {
        $row = $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => $title, 'scope' => 'national',
            'project_type_id' => 1, 'status' => 'draft', 'created_at' => '2026-11-01 10:00:00',
        ];
        $this->db->prepare(
            'INSERT INTO `project` (`' . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')'
        )->execute(array_values($row));
        return (int) $this->db->lastInsertId();
    }

    /** Seeded calls: 1 (KA171, deadline 2027-02-25), 3 (Tassili, 2027-03-31), 6 (no deadline), 8 (closed 2026-03-31). */
    private function insertCurrentAndOldProjects(): void
    {
        $this->db->exec("INSERT INTO `call` (`id`, `program_id`, `title`, `year`, `deadline`) VALUES (50, 1, 'Appel 2025', 2025, '2025-12-31')");
        // Inserted out of order on purpose.
        $this->insertProject('Appel clos avant', ['call_id' => 50, 'created_at' => '2025-10-01 10:00:00']);
        $this->insertProject('Appel sans date limite', ['call_id' => 6]);
        $this->insertProject('Sans appel avant', ['created_at' => '2025-05-01 10:00:00']);
        $this->insertProject('Appel clos cette année', ['call_id' => 8, 'created_at' => '2026-02-01 10:00:00']);
        $this->insertProject('Appel Tassili ouvert', ['call_id' => 3]);
        $this->insertProject('Sans appel cette année');
        $this->insertProject('Appel KA171 ouvert', ['call_id' => 1]);
    }

    private function insertAccount(string $fullName, int $institutionId): int
    {
        $this->db->prepare(
            "INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`) VALUES ('zz', 'zz@example.org', 'x', ?, 'holder', ?, 'active')"
        )->execute([$fullName, $institutionId]);
        return (int) $this->db->lastInsertId();
    }
}
