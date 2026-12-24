<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/**
 * The dashboard: its JSON endpoints, checked against projects and intentions
 * inserted at known dates. The clock stands at 2026-12-01.
 */
final class DashboardTest extends TestCase
{
    private const PAGE = ['controller' => 'dashboard', 'action' => 'index'];
    private const FIGURES = ['controller' => 'dashboard', 'action' => 'figures'];
    private const BREAKDOWNS = ['controller' => 'dashboard', 'action' => 'breakdowns'];
    private const PARTNERS = ['controller' => 'dashboard', 'action' => 'partners'];

    // ---------------------------------------------------------------
    // Who sees what
    // ---------------------------------------------------------------

    public function test_the_ministry_and_admin_roles_and_the_managers_open_the_dashboard_nobody_else(): void
    {
        $routes = [self::PAGE, self::FIGURES, self::BREAKDOWNS, self::PARTNERS];
        foreach ($routes as $route) {
            $this->assertStatus(302, $this->get($route));
        }
        $this->actingAs(2, 'user', 'holder', 1);
        foreach ($routes as $route) {
            $this->assertStatus(403, $this->get($route));
        }
        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin'], [3, 'manager', 'manager', 1]] as $account) {
            $this->actingAs(...$account);
            foreach ($routes as $route) {
                $this->assertStatus(200, $this->get($route));
            }
            $this->assertSee('href="index.php?controller=dashboard&amp;action=index"', $this->get(['controller' => 'call', 'action' => 'open']));
        }
    }

    // ---------------------------------------------------------------
    // Figures and rates
    // ---------------------------------------------------------------

    public function test_each_figure_counts_its_own_event_in_the_year_it_happened(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertFigures(['intentions' => 4, 'drafts' => 3, 'submitted' => 6, 'accepted' => 2, 'refused' => 1, 'pending' => 3], self::FIGURES);
        $this->assertFigures(['intentions' => 3, 'drafts' => 1, 'submitted' => 2, 'accepted' => 0, 'refused' => 0, 'pending' => 0], self::FIGURES + ['year' => '2024']);
        $this->assertFigures(['intentions' => 0, 'drafts' => 0, 'submitted' => 1, 'accepted' => 1, 'refused' => 1, 'pending' => 0], self::FIGURES + ['year' => '2025']);
        $this->assertFigures(['intentions' => 1, 'drafts' => 2, 'submitted' => 3, 'accepted' => 1, 'refused' => 0, 'pending' => 3], self::FIGURES + ['year' => '2026']);
        // A year that means nothing is no year at all.
        $this->assertFigures(['intentions' => 4], self::FIGURES + ['year' => 'abc']);
    }

    public function test_the_conversion_rate_follows_the_intentions_of_the_period_whenever_their_project_was_submitted(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        // 2 of the 4 intentions have a submitted project; both are from 2024, one was submitted in 2025.
        $this->assertSame(50, $this->json(self::FIGURES)['conversion_rate']);
        $this->assertSame(66.7, $this->json(self::FIGURES + ['year' => '2024'])['conversion_rate']);
        $this->assertSame(0, $this->json(self::FIGURES + ['year' => '2026'])['conversion_rate']);
        // No intention that year: there is no rate, which is not the same as 0 %.
        $this->assertSame(null, $this->json(self::FIGURES + ['year' => '2025'])['conversion_rate']);
    }

    public function test_the_acceptance_rate_is_accepted_over_decided_in_the_year_of_the_decision(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(66.7, $this->json(self::FIGURES)['acceptance_rate']);
        $this->assertSame(null, $this->json(self::FIGURES + ['year' => '2024'])['acceptance_rate']);
        $this->assertSame(50, $this->json(self::FIGURES + ['year' => '2025'])['acceptance_rate']);
        $this->assertSame(100, $this->json(self::FIGURES + ['year' => '2026'])['acceptance_rate']);
    }

    // ---------------------------------------------------------------
    // States and pipeline
    // ---------------------------------------------------------------

    public function test_the_states_count_each_project_once_in_the_year_it_reached_its_state(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(['draft' => 2, 'preparation' => 1, 'submitted' => 2, 'evaluation' => 1, 'accepted' => 2, 'refused' => 1], $this->json(self::FIGURES)['states']);
        $this->assertSame(['draft' => 0, 'preparation' => 0, 'submitted' => 0, 'evaluation' => 0, 'accepted' => 1, 'refused' => 1], $this->json(self::FIGURES + ['year' => '2025'])['states']);
    }

    public function test_the_funnel_counts_how_far_the_work_went_even_when_states_were_skipped(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        // 9 projects were recorded; the 2 still in draft never reached preparation, the others reached or passed it.
        $this->assertSame(['intention' => 4, 'draft' => 9, 'preparation' => 7, 'submitted' => 6, 'decided' => 3], $this->json(self::FIGURES)['funnel']);
    }

    public function test_the_funnel_dates_preparation_by_its_declaration(): void
    {
        $id = $this->insertProject(['created_at' => '2025-11-01 10:00:00', 'status' => 'preparation']);
        $history = $this->db->prepare(
            "INSERT INTO `status_history` (`project_id`, `action`, `to_status`, `event_date`, `recorded_at`, `recorded_by`) VALUES (?, ?, ?, ?, '2026-04-01 10:00:00', 2)"
        );
        $history->execute([$id, 'create', 'draft', '2025-11-01']);
        $history->execute([$id, 'transition', 'preparation', '2026-02-01']);
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(['intention' => 0, 'draft' => 1, 'preparation' => 0, 'submitted' => 0, 'decided' => 0], $this->json(self::FIGURES + ['year' => '2025'])['funnel']);
        $this->assertSame(['intention' => 0, 'draft' => 0, 'preparation' => 1, 'submitted' => 0, 'decided' => 0], $this->json(self::FIGURES + ['year' => '2026'])['funnel']);
    }

    public function test_a_cancelled_submission_no_longer_counts_as_submitted(): void
    {
        $this->insertProject(['status' => 'submitted', 'program_id' => 1, 'submitted_at' => '2026-11-05']);
        $id = $this->insertProject(['status' => 'submitted', 'program_id' => 1, 'submitted_at' => '2026-11-05']);
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertStatus(302, $this->post(['controller' => 'project', 'action' => 'cancel', 'id' => (string) $id], ['reason' => 'Erreur']));
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertFigures(['drafts' => 1, 'submitted' => 1, 'pending' => 1], self::FIGURES);
    }

    // ---------------------------------------------------------------
    // Breakdowns
    // ---------------------------------------------------------------

    public function test_breakdowns_by_program_institution_and_region(): void
    {
        $this->insertStory();
        $this->actingAs(4, 'ministry', 'ministry');

        $all = $this->json(self::BREAKDOWNS);

        // [intentions, submitted, accepted, refused, pending]; most submitted first, "no program" last.
        $this->assertSame([
            'KA171' => [2, 4, 1, 1, 2], 'PHC Tassili' => [1, 1, 1, 0, 0], 'PRFU' => [0, 1, 0, 0, 1], 'Sans programme' => [1, 0, 0, 0, 0],
        ], $this->rows($all['programs']));
        $this->assertSame([
            'UFMC1' => [0, 3, 0, 0, 3], 'ESI' => [3, 2, 1, 1, 0], 'USTHB' => [1, 1, 1, 0, 0],
        ], $this->rows($all['institutions']));
        $this->assertSame(['Centre' => [4, 3, 2, 1, 0], 'Est' => [0, 3, 0, 0, 3]], $this->rows($all['regions']));

        $of2025 = $this->json(self::BREAKDOWNS + ['year' => '2025']);
        $this->assertSame(['KA171' => [0, 1, 1, 1, 0]], $this->rows($of2025['programs']));
        $this->assertSame(['ESI' => [0, 1, 1, 1, 0]], $this->rows($of2025['institutions']));
        $this->assertSame(['Centre' => [0, 1, 1, 1, 0]], $this->rows($of2025['regions']));
    }

    public function test_the_yearly_breakdown_covers_every_year_with_its_rates_whatever_year_is_selected(): void
    {
        $this->insertStory();
        // Nothing happened between 2021 and 2024: those years are shown, at zero.
        $this->insertIntention(['created_at' => '2021-06-01 10:00:00', 'program_id' => 1]);
        $this->actingAs(4, 'ministry', 'ministry');

        foreach ([[], ['year' => '2025']] as $selected) {
            $years = $this->json(self::BREAKDOWNS + $selected)['years'];
            $this->assertSame([
                2021 => [1, 0, 0, 0, 0], 2022 => [0, 0, 0, 0, 0], 2023 => [0, 0, 0, 0, 0],
                2024 => [3, 2, 0, 0, 0], 2025 => [0, 1, 1, 1, 0], 2026 => [1, 3, 1, 0, 3],
            ], $this->rows($years));
            $this->assertSame([0, null, null, 66.7, null, 0], array_column($years, 'conversion_rate'));
            $this->assertSame([null, null, null, null, 50, 100], array_column($years, 'acceptance_rate'));
        }
    }

    public function test_the_years_run_up_to_the_current_year_of_the_clock(): void
    {
        $this->insertIntention(['created_at' => '2026-11-01 10:00:00']);
        $this->clock->set('2027-01-10 09:00:00');
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(['2026', '2027'], array_column($this->json(self::BREAKDOWNS)['years'], 'label'));
        $page = $this->get(self::PAGE);
        $this->assertSee('<option value="2027"', $page);
        $this->assertSee('<option value="2026"', $page);
        $this->assertDontSee('<option value="2025"', $page);
    }

    // ---------------------------------------------------------------
    // Partners
    // ---------------------------------------------------------------

    public function test_partners_are_counted_once_per_country_and_per_region(): void
    {
        $this->insertPartnerships();
        $this->actingAs(4, 'ministry', 'ministry');

        $partners = $this->json(self::PARTNERS);
        $this->assertSame(['Allemagne' => 1, 'Belgique' => 1, 'France' => 1], array_column($partners['countries'], 'partners', 'label'));
        // The French partner works with both regions.
        $this->assertSame(['Centre' => 2, 'Est' => 2], array_column($partners['regions'], 'partners', 'label'));

        // A partnership counts in the year its project was created.
        $of2025 = $this->json(self::PARTNERS + ['year' => '2025']);
        $this->assertSame(['Belgique' => 1, 'France' => 1], array_column($of2025['countries'], 'partners', 'label'));
        $this->assertSame(['Est' => 2], array_column($of2025['regions'], 'partners', 'label'));
    }

    // ---------------------------------------------------------------
    // Archived and logically deleted
    // ---------------------------------------------------------------

    public function test_logically_deleted_reference_data_is_not_counted_but_the_projects_still_are(): void
    {
        $this->insertStory();
        $this->insertPartnerships();
        $this->actingAs(4, 'ministry', 'ministry');
        $before = $this->json(self::FIGURES);
        $this->db->exec("UPDATE `funding_program` SET `deleted_at` = '2026-06-01' WHERE `id` = 1");
        $this->db->exec("UPDATE `institution` SET `deleted_at` = '2026-06-01' WHERE `id` = 2");
        $this->db->exec("UPDATE `region` SET `deleted_at` = '2026-06-01' WHERE `id` = 2");
        $this->db->exec("UPDATE `partner` SET `deleted_at` = '2026-06-01' WHERE `id` = 1");
        $this->db->exec("UPDATE `country` SET `deleted_at` = '2026-06-01' WHERE `id` = 9");

        $breakdowns = $this->json(self::BREAKDOWNS);
        $this->assertSame(['PHC Tassili', 'PRFU', 'Sans programme'], array_column($breakdowns['programs'], 'label'));
        $this->assertSame(['UFMC1', 'ESI'], array_column($breakdowns['institutions'], 'label'));
        $this->assertSame(['Centre'], array_column($breakdowns['regions'], 'label'));
        $partners = $this->json(self::PARTNERS);
        $this->assertSame(['Allemagne'], array_column($partners['countries'], 'label'));
        $this->assertSame(['Centre' => 1], array_column($partners['regions'], 'partners', 'label'));
        $this->assertSame($before, $this->json(self::FIGURES));
    }

    // ---------------------------------------------------------------
    // Scope
    // ---------------------------------------------------------------

    public function test_the_ministry_can_look_at_one_institution(): void
    {
        $this->insertStory();
        $this->insertPartnerships();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertFigures(['intentions' => 1, 'drafts' => 1, 'submitted' => 1, 'accepted' => 1, 'refused' => 0, 'pending' => 0], self::FIGURES + ['institution' => '2']);
        $this->assertFigures(['intentions' => 1, 'submitted' => 0, 'accepted' => 1], self::FIGURES + ['institution' => '2', 'year' => '2026']);
        $this->assertSame(['USTHB'], array_column($this->json(self::BREAKDOWNS + ['institution' => '2'])['institutions'], 'label'));
        $this->assertSame(['Belgique', 'France'], array_column($this->json(self::PARTNERS + ['institution' => '7'])['countries'], 'label'));
        // An institution that does not exist is no choice at all: the whole country.
        foreach (['999', 'x'] as $unknown) {
            $this->assertFigures(['intentions' => 4], self::FIGURES + ['institution' => $unknown]);
        }
        $this->assertSee('name="institution"', $this->get(self::PAGE));
    }

    public function test_a_manager_sees_only_their_institution_whatever_the_request_says(): void
    {
        $this->insertStory();
        $this->insertPartnerships(); // two more ESI drafts
        $this->actingAs(3, 'manager', 'manager', 1);

        foreach ([[], ['institution' => '2'], ['institution' => ''], ['region' => '2']] as $tampered) {
            $this->assertFigures(['intentions' => 3, 'drafts' => 4, 'submitted' => 2, 'accepted' => 1, 'refused' => 1, 'pending' => 0], self::FIGURES + $tampered);
            $breakdowns = $this->json(self::BREAKDOWNS + $tampered);
            $this->assertSame(['ESI'], array_column($breakdowns['institutions'], 'label'));
            $this->assertSame(['KA171', 'Sans programme'], array_column($breakdowns['programs'], 'label'));
            $this->assertSame(['Allemagne', 'France'], array_column($this->json(self::PARTNERS + $tampered)['countries'], 'label'));
        }
        $page = $this->get(self::PAGE + ['institution' => '2']);
        $this->assertDontSee('name="institution"', $page);
        $this->assertDontSee('USTHB', $page);
        $this->assertSee('name="year"', $page);
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Three years of activity:
     *   ESI (1)    intention A of 2024, its project submitted in 2024, accepted in 2025;
     *              intention B of 2024, its project submitted in 2025, refused in 2025, archived;
     *              intention C of 2024, abandoned and archived;
     *              a draft of 2024, archived; a draft of 2026;
     *   USTHB (2)  intention D of 2026, its project still in preparation (2026);
     *              a project submitted in 2024, accepted in 2026;
     *   UFMC1 (7)  created in 2025: two projects submitted in 2026, one in evaluation since 2026.
     */
    private function insertStory(): void
    {
        $a = $this->insertIntention(['created_at' => '2024-02-01 10:00:00', 'program_id' => 1, 'status' => 'converted']);
        $b = $this->insertIntention(['created_at' => '2024-12-31 23:30:00', 'program_id' => 1, 'status' => 'converted']);
        $this->insertIntention(['created_at' => '2024-03-01 10:00:00', 'status' => 'abandoned', 'archived_at' => '2024-05-01 10:00:00']);
        $d = $this->insertIntention(['created_at' => '2026-01-01 00:10:00', 'institution_id' => 2, 'program_id' => 3, 'status' => 'converted']);

        $this->insertProject(['intention_id' => $a, 'program_id' => 1, 'created_at' => '2024-02-10 10:00:00', 'status' => 'accepted', 'submitted_at' => '2024-06-01', 'decision_date' => '2025-01-15']);
        $this->insertProject(['intention_id' => $b, 'program_id' => 1, 'created_at' => '2025-01-05 10:00:00', 'status' => 'refused', 'submitted_at' => '2025-03-01', 'decision_date' => '2025-09-01', 'archived_at' => '2025-10-01 10:00:00']);
        $this->insertProject(['created_at' => '2024-04-01 10:00:00', 'archived_at' => '2024-11-01 10:00:00']);
        $this->insertProject(['created_at' => '2026-04-01 10:00:00']);
        $this->insertProject(['intention_id' => $d, 'institution_id' => 2, 'program_id' => 3, 'created_at' => '2026-02-01 10:00:00', 'status' => 'preparation']);
        $this->insertProject(['institution_id' => 2, 'program_id' => 3, 'created_at' => '2024-05-01 10:00:00', 'status' => 'accepted', 'submitted_at' => '2024-12-31', 'decision_date' => '2026-01-01']);
        $this->insertProject(['institution_id' => 7, 'program_id' => 1, 'created_at' => '2025-05-01 10:00:00', 'status' => 'submitted', 'submitted_at' => '2026-02-01']);
        $this->insertProject(['institution_id' => 7, 'program_id' => 1, 'created_at' => '2025-05-01 10:00:00', 'status' => 'submitted', 'submitted_at' => '2026-02-01']);
        $this->insertProject(['institution_id' => 7, 'program_id' => 4, 'created_at' => '2025-05-01 10:00:00', 'status' => 'evaluation', 'submitted_at' => '2026-03-01']);
    }

    private function insertIntention(array $over = []): int
    {
        return $this->insert('intention', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => 'Intention', 'idea' => 'Idée', 'created_at' => '2026-11-01 10:00:00',
        ]);
    }

    private function insertProject(array $over = []): int
    {
        return $this->insert('project', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet', 'scope' => 'national',
            'project_type_id' => 1, 'status' => 'draft', 'created_at' => '2026-11-01 10:00:00',
        ]);
    }

    private function insert(string $table, array $row): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')'
        )->execute(array_values($row));
        return (int) $this->db->lastInsertId();
    }

    private function json(array $query): array
    {
        $response = $this->get($query);
        $this->assertStatus(200, $response);
        $this->assertSame('application/json; charset=utf-8', $response->headers['Content-Type'] ?? null);
        return json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
    }

    /** Checks the figures named in $expected. */
    private function assertFigures(array $expected, array $query): void
    {
        $actual = $this->json($query);
        foreach ($expected as $figure => $count) {
            $this->assertSame($count, $actual[$figure] ?? null, "$figure, " . json_encode($query) . ' :');
        }
    }

    /** Seeded partners: 1 (France) with ESI twice and UFMC1, 2 (Germany) with ESI in 2026, 5 (Belgium) with UFMC1 in 2025. */
    private function insertPartnerships(): void
    {
        $esi = $this->insertProject(['created_at' => '2026-05-01 10:00:00']);
        $archived = $this->insertProject(['created_at' => '2026-05-01 10:00:00', 'archived_at' => '2026-06-01 10:00:00']);
        $ufmc = $this->insertProject(['created_at' => '2025-05-01 10:00:00', 'institution_id' => 7]);
        foreach ([[$esi, 1], [$archived, 1], [$archived, 2], [$ufmc, 1], [$ufmc, 5]] as [$project, $partner]) {
            $this->insert('project_partner', ['project_id' => $project, 'partner_id' => $partner, 'role' => 'partner']);
        }
    }

    /** The rows of a breakdown, as label => [intentions, submitted, accepted, refused, pending]. */
    private function rows(array $breakdown): array
    {
        $rows = [];
        foreach ($breakdown as $row) {
            $rows[$row['label']] = [$row['intentions'], $row['submitted'], $row['accepted'], $row['refused'], $row['pending']];
        }
        return $rows;
    }
}
