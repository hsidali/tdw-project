<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/**
 * The partner analysis: its two JSON addresses, the ranking and the page of
 * one partner, checked against collaborations between seeded partners and
 * projects inserted at known dates (see insertCollaborations). Seeded
 * partners used: 1 Sorbonne (France), 7 Lund (Suède), 9 Tsinghua (Chine),
 * 15 Tunis El Manar (Tunisie).
 */
final class PartnerAnalysisTest extends TestCase
{
    private const PAGE = ['controller' => 'partner', 'action' => 'index'];
    private const RESULTS = ['controller' => 'partner', 'action' => 'results'];
    private const FIGURES = ['controller' => 'partner', 'action' => 'figures'];
    private const PLACES = ['controller' => 'partner', 'action' => 'places'];
    private const SHOW = ['controller' => 'partner', 'action' => 'show'];

    // ---------------------------------------------------------------
    // Who sees what
    // ---------------------------------------------------------------

    public function test_the_ministry_and_admin_roles_and_the_managers_open_the_analysis_nobody_else(): void
    {
        $routes = [self::PAGE, self::RESULTS, self::FIGURES, self::PLACES, self::SHOW + ['id' => '1']];
        foreach ($routes as $route) {
            $this->assertStatus(302, $this->get($route));
        }
        $this->actingAs(2, 'user', 'holder', 1);
        foreach ($routes as $route) {
            $this->assertStatus(403, $this->get($route));
        }
        $this->assertDontSee('controller=partner', $this->get(['controller' => 'call', 'action' => 'open']));
        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin'], [3, 'manager', 'manager', 1]] as $account) {
            $this->actingAs(...$account);
            foreach ($routes as $route) {
                $this->assertStatus(200, $this->get($route));
            }
            $this->assertSee('href="index.php?controller=partner&amp;action=index"', $this->get(['controller' => 'call', 'action' => 'open']));
        }
    }

    // ---------------------------------------------------------------
    // Counts by country and by continent
    // ---------------------------------------------------------------

    public function test_collaborations_are_counted_by_country_all_submitted_and_accepted(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame([
            ['label' => 'Suède', 'total' => 3, 'submitted' => 3, 'accepted' => 1],
            ['label' => 'France', 'total' => 3, 'submitted' => 2, 'accepted' => 1],
            ['label' => 'Chine', 'total' => 2, 'submitted' => 1, 'accepted' => 0],
            ['label' => 'Tunisie', 'total' => 1, 'submitted' => 0, 'accepted' => 0],
        ], $this->json(self::PLACES)['countries']);
    }

    public function test_collaborations_are_counted_by_continent_all_submitted_and_accepted(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame([
            ['label' => 'Europe', 'total' => 6, 'submitted' => 5, 'accepted' => 2],
            ['label' => 'Asie', 'total' => 2, 'submitted' => 1, 'accepted' => 0],
            ['label' => 'Afrique', 'total' => 1, 'submitted' => 0, 'accepted' => 0],
        ], $this->json(self::PLACES)['continents']);
    }

    public function test_the_cards_count_the_partners_once_and_every_collaboration(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertSame(['partners' => 0, 'total' => 0, 'submitted' => 0, 'accepted' => 0], $this->json(self::FIGURES));

        $this->insertCollaborations();
        $this->assertSame(['partners' => 4, 'total' => 9, 'submitted' => 6, 'accepted' => 2], $this->json(self::FIGURES));
    }

    public function test_two_partners_of_one_country_in_a_project_are_two_collaborations(): void
    {
        $lyon = $this->insert('partner', ['name' => 'INSA Lyon', 'normalized_name' => 'insa lyon', 'country_id' => 5, 'city' => 'Lyon', 'type' => 'university']);
        $this->insertProject(['title' => 'Projet double'], [1, $lyon]);
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(['France' => 2], array_column($this->json(self::PLACES)['countries'], 'total', 'label'));
    }

    public function test_a_logically_deleted_partner_no_longer_counts_and_a_deleted_country_has_no_row(): void
    {
        $this->insertCollaborations();
        $this->db->exec("UPDATE `partner` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 1");
        $this->db->exec("UPDATE `country` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 12");
        $this->actingAs(4, 'ministry', 'ministry');

        $places = $this->json(self::PLACES);
        $this->assertSame(['Suède' => 3, 'Tunisie' => 1], array_column($places['countries'], 'total', 'label'));
        // The continent and the partner are still there.
        $this->assertSame(['Europe' => 3, 'Asie' => 2, 'Afrique' => 1], array_column($places['continents'], 'total', 'label'));
        $this->assertSame(['Lund University', 'Tsinghua University', 'Université de Tunis El Manar'], array_keys($this->ranking()));
        $this->assertStatus(404, $this->get(self::SHOW + ['id' => '1']));
    }

    // ---------------------------------------------------------------
    // Ranking
    // ---------------------------------------------------------------

    public function test_partners_are_ranked_by_shared_projects_then_by_submitted_ones(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        // projects, submitted, accepted, institutions
        $this->assertSame([
            'Lund University' => [3, 3, 1, 3],
            'Sorbonne Université' => [3, 2, 1, 2],
            'Tsinghua University' => [2, 1, 0, 2],
            'Université de Tunis El Manar' => [1, 0, 0, 1],
        ], $this->ranking());
        $this->assertSee('4 partenaires', $this->get(self::RESULTS));
        $this->assertSee('href="index.php?controller=partner&amp;action=show&amp;id=7">Lund University</a>', $this->get(self::RESULTS));
        $this->assertDontSee('<!DOCTYPE', $this->get(self::RESULTS));
    }

    public function test_the_ranking_is_paginated_and_its_links_keep_the_filters(): void
    {
        $this->insertProject([], range(1, 12));
        $this->actingAs(4, 'ministry', 'ministry');

        $second = $this->get(self::RESULTS + ['page' => '2', 'from' => '2024-01-01']);
        $this->assertSee('12 partenaires', $second);
        $this->assertSee('controller=partner&amp;action=index&amp;from=2024-01-01&amp;page=1', $second);
        $this->assertSame(2, substr_count($second->body, '<tr><td>'));
    }

    // ---------------------------------------------------------------
    // Filters and scope
    // ---------------------------------------------------------------

    public function test_the_filters_apply_alone_and_combined_to_the_counts_and_the_ranking(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        foreach ([
            [['country' => '5'], ['Sorbonne Université' => 3]],
            [['program' => '3'], ['Lund University' => 1, 'Sorbonne Université' => 1]],
            [['institution' => '7'], ['Lund University' => 1, 'Sorbonne Université' => 1, 'Université de Tunis El Manar' => 1]],
            [['region' => '2'], ['Lund University' => 1, 'Sorbonne Université' => 1, 'Université de Tunis El Manar' => 1]],
            // The period is the one the project was created in, both ends included.
            [['from' => '2025-01-01', 'to' => '2025-06-15'], ['Lund University' => 2, 'Sorbonne Université' => 1, 'Tsinghua University' => 1]],
            [['program' => '1', 'institution' => '1', 'country' => '12', 'from' => '2026-01-01'], ['Tsinghua University' => 1]],
            [['program' => '3', 'country' => '12'], []],
        ] as [$filters, $expected]) {
            $asked = json_encode($filters) . ' :';
            $this->assertSame($expected, array_map(fn(array $n) => $n[0], $this->ranking($filters)), $asked);
            $places = $this->json(self::PLACES + $filters);
            $this->assertSame(array_sum($expected), array_sum(array_column($places['countries'], 'total')), $asked);
            $this->assertSame(array_sum($expected), array_sum(array_column($places['continents'], 'total')), $asked);
            $this->assertSame(array_sum($expected), $this->json(self::FIGURES + $filters)['total'], $asked);
        }
    }

    public function test_the_page_shows_the_filters_of_its_address(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PAGE + ['country' => '5', 'program' => '3', 'institution' => '7', 'from' => '2026-01-01']);

        $this->assertSee('<option value="5" selected>France</option>', $page);
        $this->assertSee('<option value="3" selected>PHC Tassili</option>', $page);
        $this->assertSee('<option value="7" selected>', $page);
        $this->assertSee('value="2026-01-01"', $page);
    }

    public function test_a_manager_only_gets_their_institution_whatever_the_request_says(): void
    {
        $this->insertCollaborations();
        $this->actingAs(3, 'manager', 'manager', 1);

        foreach ([[], ['institution' => '7'], ['region' => '2']] as $asked) {
            $this->assertSame(['partners' => 3, 'total' => 4, 'submitted' => 2, 'accepted' => 2], $this->json(self::FIGURES + $asked));
            $this->assertSame(['France' => 2, 'Suède' => 1, 'Chine' => 1], array_column($this->json(self::PLACES + $asked)['countries'], 'total', 'label'));
            $results = $this->get(self::RESULTS + $asked);
            $this->assertSee('3 partenaires', $results);
            $this->assertDontSee('Tunis El Manar', $results);
        }
        $page = $this->get(self::PAGE);
        $this->assertDontSee('name="institution"', $page);
        $this->assertDontSee('name="region"', $page);

        $partner = $this->get(self::SHOW + ['id' => '7', 'institution' => '7']);
        $this->assertSee('Projet Alpha', $partner);
        $this->assertDontSee('Projet Gamma', $partner);
        $this->assertDontSee('UFMC1', $partner);
    }

    // ---------------------------------------------------------------
    // The page of a partner
    // ---------------------------------------------------------------

    public function test_a_partner_page_shows_its_details_projects_and_institutions(): void
    {
        $ids = $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $page = $this->get(self::SHOW + ['id' => '7']);
        foreach (['Lund University', 'Université', 'Suède', 'Europe', 'href="https://www.lunduniversity.lu.se/"', '3 projets', 'ESI', 'USTHB', 'UFMC1'] as $text) {
            $this->assertSee($text, $page);
        }
        foreach (['Alpha', 'Gamma', 'Delta'] as $name) {
            $this->assertSee('controller=project&amp;action=show&amp;id=' . $ids[$name] . "\">Projet $name</a>", $page);
        }
        $this->assertDontSee('Projet Beta', $page);
        // Delta is archived: it stays listed, and says so.
        $this->assertSee('Archivé', $page);
        $this->assertSee('Coordinateur', $page);
    }

    public function test_a_partner_without_a_project_has_a_page_and_an_unknown_one_does_not(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertSee('Aucun projet', $this->get(self::SHOW + ['id' => '14']));
        foreach (['99999', 'abc', ''] as $id) {
            $this->assertStatus(404, $this->get(self::SHOW + ['id' => $id]));
        }
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Known collaborations:
     *   Alpha    ESI, PHC Tassili, 2025, accepted: Sorbonne, Lund;
     *   Beta     ESI, KA171, 2026, draft: Sorbonne, Tsinghua;
     *   Gamma    UFMC1, KA171, 2026, in evaluation: Sorbonne, Lund;
     *   Delta    USTHB, no program, 2025, refused then archived: Lund, Tsinghua;
     *   Epsilon  UFMC1, no program, 2026, draft: Tunis El Manar;
     * and a project without any partner.
     * The first partner of each is its coordinator.
     *
     * @return array<string, int> name => project id
     */
    private function insertCollaborations(): array
    {
        $this->insertProject(['title' => 'Projet seul'], []);
        return [
            'Alpha' => $this->insertProject(['title' => 'Projet Alpha', 'program_id' => 3, 'created_at' => '2025-03-01 10:00:00', 'status' => 'accepted', 'submitted_at' => '2025-04-01', 'decision_date' => '2026-02-01'], [1, 7]),
            'Beta' => $this->insertProject(['title' => 'Projet Beta', 'program_id' => 1, 'created_at' => '2026-03-01 10:00:00'], [1, 9]),
            'Gamma' => $this->insertProject(['title' => 'Projet Gamma', 'program_id' => 1, 'institution_id' => 7, 'created_at' => '2026-01-01 00:00:00', 'status' => 'evaluation', 'submitted_at' => '2026-02-01'], [1, 7]),
            'Delta' => $this->insertProject(['title' => 'Projet Delta', 'institution_id' => 2, 'created_at' => '2025-06-15 23:30:00', 'status' => 'refused', 'submitted_at' => '2025-07-01', 'decision_date' => '2025-12-01', 'archived_at' => '2026-01-10 10:00:00'], [7, 9]),
            'Epsilon' => $this->insertProject(['title' => 'Projet Epsilon', 'institution_id' => 7, 'created_at' => '2026-05-01 10:00:00'], [15]),
        ];
    }

    /** @param int[] $partners the coordinator first */
    private function insertProject(array $over, array $partners): int
    {
        $id = $this->insert('project', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet', 'scope' => 'international',
            'project_type_id' => 1, 'status' => 'draft', 'created_at' => '2026-11-01 10:00:00',
        ]);
        foreach ($partners as $rank => $partner) {
            $this->insert('project_partner', ['project_id' => $id, 'partner_id' => $partner, 'role' => $rank === 0 ? 'coordinator' : 'partner']);
        }
        return $id;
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

    /** The ranking a national reader sees, in its order: partner => its numbers (projects, submitted, accepted, institutions). */
    private function ranking(array $filters = []): array
    {
        preg_match_all('#<tr><td><a [^>]*>([^<]+)</a></td>(.*?)</tr>#s', $this->get(self::RESULTS + $filters)->body, $rows, PREG_SET_ORDER);
        $ranking = [];
        foreach ($rows as [, $name, $cells]) {
            preg_match_all('#<td>(\d+)</td>#', $cells, $numbers);
            $ranking[$name] = array_map('intval', $numbers[1]);
        }
        return $ranking;
    }
}
