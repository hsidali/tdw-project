<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * What the world map shows. Unlike PartnerAnalysis, which counts
 * collaborations, the map counts different partners and different projects:
 * a project with two partners in a country is one project there. Archived
 * projects count; a logically deleted partner does not, and a logically
 * deleted country has no marker of its own.
 */
final class CollaborationMap extends Model
{
    /** 1 to count the Algerian partners too, 0 to leave them out. */
    private const ALGERIA = '(? = 1 OR c.`iso2` <> \'' . Country::ALGERIA . '\')';

    private const COUNTS = 'COUNT(DISTINCT pa.`id`) AS `partners`, COUNT(DISTINCT pr.`id`) AS `projects`';

    /** @return array<int, array{code: string, name: string, lat: float, lng: float, zoom: int, partners: int, projects: int}> */
    public function continents(bool $withAlgeria): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.`continent` AS `code`, ' . self::COUNTS . PartnerAnalysis::FROM . '
             WHERE ' . self::ALGERIA . '
             GROUP BY c.`continent` ORDER BY `partners` DESC, `projects` DESC, `code`'
        );
        $stmt->execute([(int) $withAlgeria]);
        return array_map(fn(array $r) => [
            'code' => $r['code'], 'name' => Country::CONTINENTS[$r['code']], ...Country::CONTINENT_POSITIONS[$r['code']],
            'partners' => (int) $r['partners'], 'projects' => (int) $r['projects'],
        ], $stmt->fetchAll());
    }

    /** @return array<int, array{id: int, name: string, continent: string, lat: float, lng: float, partners: int, projects: int}> */
    public function countries(bool $withAlgeria): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.`id`, c.`name`, c.`continent`, c.`lat`, c.`lng`, ' . self::COUNTS . PartnerAnalysis::FROM . '
             WHERE c.`deleted_at` IS NULL AND ' . self::ALGERIA . '
             GROUP BY c.`id`, c.`name`, c.`continent`, c.`lat`, c.`lng` ORDER BY `partners` DESC, `projects` DESC, c.`name`'
        );
        $stmt->execute([(int) $withAlgeria]);
        return array_map(fn(array $r) => [
            'id' => (int) $r['id'], 'name' => $r['name'], 'continent' => $r['continent'], 'lat' => (float) $r['lat'], 'lng' => (float) $r['lng'],
            'partners' => (int) $r['partners'], 'projects' => (int) $r['projects'],
        ], $stmt->fetchAll());
    }

    /**
     * The collaborations with one country.
     *
     * @return array{partners: array<int, array<string, mixed>>, institutions: array<int, array<string, mixed>>, projects: array<int, array<string, mixed>>}
     */
    public function ofCountry(int $countryId): array
    {
        return $this->collaborationsOf('c.`id`', $countryId);
    }

    /**
     * The collaborations with one partner.
     *
     * @return array{partners: array<int, array<string, mixed>>, institutions: array<int, array<string, mixed>>, projects: array<int, array<string, mixed>>}
     */
    public function ofPartner(int $partnerId): array
    {
        return $this->collaborationsOf('pa.`id`', $partnerId);
    }

    /**
     * The partners (id, name, city, lat, lng, projects) and the institutions
     * (name, projects), the most shared projects first, then the projects
     * (id, title, institution), the latest created first.
     *
     * @param string $column SQL written in this class, never anything from a request
     * @return array{partners: array<int, array<string, mixed>>, institutions: array<int, array<string, mixed>>, projects: array<int, array<string, mixed>>}
     */
    private function collaborationsOf(string $column, int $id): array
    {
        $institution = 'COALESCE(NULLIF(i.`acronym`, \'\'), i.`name`)';
        $from = PartnerAnalysis::FROM . ' JOIN `institution` i ON i.`id` = pr.`institution_id`';
        $partners = $this->rows(
            'SELECT pa.`id`, pa.`name`, pa.`city`, pa.`lat`, pa.`lng`, COUNT(*) AS `projects`' . PartnerAnalysis::FROM . "
             WHERE $column = ? GROUP BY pa.`id`, pa.`name`, pa.`city`, pa.`lat`, pa.`lng` ORDER BY `projects` DESC, pa.`name`", $id,
        );
        $institutions = $this->rows(
            "SELECT MAX($institution) AS `name`, COUNT(DISTINCT pr.`id`) AS `projects` $from
             WHERE $column = ? AND i.`deleted_at` IS NULL GROUP BY i.`id` ORDER BY `projects` DESC, `name`", $id,
        );
        $projects = $this->rows(
            "SELECT DISTINCT pr.`id`, pr.`title`, $institution AS `institution`, pr.`created_at` $from
             WHERE $column = ? ORDER BY pr.`created_at` DESC, pr.`id` DESC", $id,
        );
        $degrees = fn(?string $value) => $value === null ? null : (float) $value;
        return [
            'partners' => array_map(fn(array $r) => [
                'id' => (int) $r['id'], 'name' => $r['name'], 'city' => $r['city'],
                'lat' => $degrees($r['lat']), 'lng' => $degrees($r['lng']), 'projects' => (int) $r['projects'],
            ], $partners),
            'institutions' => array_map(fn(array $r) => ['name' => $r['name'], 'projects' => (int) $r['projects']], $institutions),
            'projects' => array_map(fn(array $r) => ['id' => (int) $r['id'], 'title' => $r['title'], 'institution' => $r['institution']], $projects),
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(string $query, int $id): array
    {
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }
}
