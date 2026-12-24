<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/**
 * The world map of collaborations: what its JSON addresses count and list,
 * checked against known projects (see insertCollaborations). The drawing
 * itself is checked by hand. Seeded partners used: 1 Sorbonne (France),
 * 7 Lund (Suède), 9 Tsinghua (Chine), 15 Tunis El Manar (Tunisie),
 * 18 CERIST (Algérie).
 */
final class MapTest extends TestCase
{
    private const PAGE = ['controller' => 'map', 'action' => 'index'];
    private const PLACES = ['controller' => 'map', 'action' => 'places'];
    private const COUNTRY = ['controller' => 'map', 'action' => 'country'];
    private const PARTNER = ['controller' => 'map', 'action' => 'partner'];

    // ---------------------------------------------------------------
    // Who sees the map
    // ---------------------------------------------------------------

    public function test_the_ministry_and_admin_roles_open_the_map_nobody_else(): void
    {
        $routes = [self::PAGE, self::PLACES, self::COUNTRY + ['id' => '5'], self::PARTNER + ['id' => '1']];
        $entry = 'href="index.php?controller=map&amp;action=index"';
        foreach ($routes as $route) {
            $this->assertStatus(302, $this->get($route));
        }
        foreach ([[2, 'user', 'holder', 1], [3, 'manager', 'manager', 1]] as $account) {
            $this->actingAs(...$account);
            foreach ($routes as $route) {
                $this->assertStatus(403, $this->get($route));
            }
            $this->assertDontSee($entry, $this->get(['controller' => 'call', 'action' => 'open']));
        }
        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin']] as $account) {
            $this->actingAs(...$account);
            foreach ($routes as $route) {
                $this->assertStatus(200, $this->get($route));
            }
            $this->assertSee($entry, $this->get(['controller' => 'call', 'action' => 'open']));
        }
    }

    public function test_the_page_offers_the_switch_and_leaves_the_algerian_partners_out_at_first(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PAGE);
        $this->assertSee('value="partners" aria-pressed="true"', $page);
        $this->assertSee('value="projects" aria-pressed="false"', $page);
        $this->assertSee('name="algeria" value="1">', $page);
    }

    // ---------------------------------------------------------------
    // Counts by continent and by country
    // ---------------------------------------------------------------

    public function test_partners_and_projects_are_counted_once_per_continent(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        // Alpha has two European partners and is still one project.
        $this->assertSame([
            'Europe' => [3, 3], 'Afrique' => [1, 1], 'Asie' => [1, 1],
        ], $this->counts('continents'));
    }

    public function test_partners_and_projects_are_counted_once_per_country(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame([
            'France' => [2, 2], 'Suède' => [1, 2], 'Chine' => [1, 1], 'Tunisie' => [1, 1],
        ], $this->counts('countries'));
    }

    public function test_each_continent_has_a_zoom_position_and_each_country_its_centre(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $places = $this->json(self::PLACES);
        foreach ($places['continents'] as $continent) {
            $this->assertTrue($continent['zoom'] > 2, $continent['name'] . ' : le zoom ne rapproche pas.');
            $this->assertTrue(abs($continent['lat']) <= 90 && abs($continent['lng']) <= 180, $continent['name'] . ' : position impossible.');
        }
        $sweden = array_values(array_filter($places['countries'], fn(array $c) => $c['name'] === 'Suède'))[0];
        $this->assertSame([18, 'EU', 60.1282, 18.6435], [$sweden['id'], $sweden['continent'], $sweden['lat'], $sweden['lng']]);
    }

    public function test_algerian_partners_count_only_when_asked_for(): void
    {
        $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        // CERIST is in Beta and Delta; Gamma already counts for Africa, through Tunis.
        $this->assertSame([2, 3], $this->counts('continents', ['algeria' => '1'])['Afrique']);
        $this->assertSame([1, 2], $this->counts('countries', ['algeria' => '1'])['Algérie']);
        $this->assertSame([3, 3], $this->counts('continents', ['algeria' => '1'])['Europe']);
        foreach ([[], ['algeria' => '0'], ['algeria' => 'x']] as $asked) {
            $this->assertSame([1, 1], $this->counts('continents', $asked)['Afrique']);
            $this->assertSame(false, isset($this->counts('countries', $asked)['Algérie']));
        }
    }

    public function test_a_deleted_partner_no_longer_counts_and_a_deleted_country_has_no_marker(): void
    {
        $this->insertCollaborations();
        $this->db->exec("UPDATE `partner` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 1");
        $this->db->exec("UPDATE `country` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 12");
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame(['Suède' => [1, 2], 'France' => [1, 1], 'Tunisie' => [1, 1]], $this->counts('countries'));
        $this->assertSame(['Europe' => [2, 2], 'Afrique' => [1, 1], 'Asie' => [1, 1]], $this->counts('continents'));
    }

    // ---------------------------------------------------------------
    // The content of the pop-ups
    // ---------------------------------------------------------------

    public function test_a_country_lists_its_partners_the_institutions_and_the_projects_with_their_links(): void
    {
        $ids = $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $france = $this->json(self::COUNTRY + ['id' => '5']);
        $this->assertSame('France', $france['name']);
        // The most shared projects first. INSA Lyon has no coordinates: no marker of its own.
        $this->assertSame([
            ['id' => 1, 'name' => 'Sorbonne Université', 'city' => 'Paris', 'lat' => 48.8462, 'lng' => 2.356, 'projects' => 2, 'url' => 'index.php?controller=partner&action=show&id=1'],
            ['id' => $ids['Lyon'], 'name' => 'INSA Lyon', 'city' => 'Lyon', 'lat' => null, 'lng' => null, 'projects' => 1, 'url' => 'index.php?controller=partner&action=show&id=' . $ids['Lyon']],
        ], $france['partners']);
        // Alpha has both partners: one project all the same.
        $this->assertSame([['ESI', 2]], $this->institutions($france));
        $this->assertSame([
            ['id' => $ids['Beta'], 'title' => 'Projet Beta', 'institution' => 'ESI', 'url' => 'index.php?controller=project&action=show&id=' . $ids['Beta']],
            ['id' => $ids['Alpha'], 'title' => 'Projet Alpha', 'institution' => 'ESI', 'url' => 'index.php?controller=project&action=show&id=' . $ids['Alpha']],
        ], $france['projects']);

        $sweden = $this->json(self::COUNTRY + ['id' => '18']);
        $this->assertSame(['Lund University'], array_column($sweden['partners'], 'name'));
        $this->assertSame([['ESI', 1], ['UFMC1', 1]], $this->institutions($sweden));
        $this->assertSame(['Projet Gamma', 'Projet Alpha'], array_column($sweden['projects'], 'title'));
    }

    public function test_a_partner_marker_lists_only_what_that_partner_takes_part_in(): void
    {
        $ids = $this->insertCollaborations();
        $this->actingAs(4, 'ministry', 'ministry');

        $lyon = $this->json(self::PARTNER + ['id' => (string) $ids['Lyon']]);
        $this->assertSame('INSA Lyon', $lyon['name']);
        $this->assertSame([$ids['Lyon']], array_column($lyon['partners'], 'id'));
        $this->assertSame([['ESI', 1]], $this->institutions($lyon));
        $this->assertSame(['Projet Alpha'], array_column($lyon['projects'], 'title'));
    }

    public function test_an_unknown_or_deleted_country_or_partner_is_not_found(): void
    {
        $this->db->exec("UPDATE `partner` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 1");
        $this->db->exec("UPDATE `country` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 1");
        $this->actingAs(4, 'ministry', 'ministry');
        foreach (['1', '99999', 'abc', ''] as $id) {
            $this->assertStatus(404, $this->get(self::COUNTRY + ['id' => $id]));
            $this->assertStatus(404, $this->get(self::PARTNER + ['id' => $id]));
        }
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Known projects:
     *   Alpha  ESI: Sorbonne, INSA Lyon (no coordinates), Lund;
     *   Beta   ESI: Sorbonne, Tsinghua, CERIST;
     *   Gamma  UFMC1, archived: Lund, Tunis El Manar;
     *   Delta  USTHB: CERIST;
     * and a project without any partner.
     *
     * @return array<string, int> name => id of the projects, and of INSA Lyon
     */
    private function insertCollaborations(): array
    {
        $lyon = $this->insert('partner', ['name' => 'INSA Lyon', 'normalized_name' => 'insa lyon', 'country_id' => 5, 'city' => 'Lyon', 'type' => 'university']);
        $this->insertProject(['title' => 'Projet seul'], []);
        return [
            'Lyon' => $lyon,
            'Alpha' => $this->insertProject(['title' => 'Projet Alpha'], [1, $lyon, 7]),
            'Beta' => $this->insertProject(['title' => 'Projet Beta'], [1, 9, 18]),
            'Gamma' => $this->insertProject(['title' => 'Projet Gamma', 'institution_id' => 7, 'archived_at' => '2026-11-10 10:00:00'], [7, 15]),
            'Delta' => $this->insertProject(['title' => 'Projet Delta', 'institution_id' => 2], [18]),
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

    /** [institution, projects] pairs of a pop-up, in the order of the answer. */
    private function institutions(array $popup): array
    {
        return array_map(fn(array $i) => [$i['name'], $i['projects']], $popup['institutions']);
    }

    /** name => [partners, projects], in the order of the answer. */
    private function counts(string $level, array $asked = []): array
    {
        $counts = [];
        foreach ($this->json(self::PLACES + $asked)[$level] as $place) {
            $counts[$place['name']] = [$place['partners'], $place['projects']];
        }
        return $counts;
    }
}
