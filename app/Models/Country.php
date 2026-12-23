<?php
declare(strict_types=1);

namespace App\Models;

/** The countries of the platform (table `country`). */
final class Country extends ReferenceModel
{
    public const TABLE = 'country';
    public const TITLE = 'Pays';
    public const SINGULAR = 'Pays';

    /** The code of Algeria, whose partners the map hides by default. */
    public const ALGERIA = 'DZ';

    /** The names of the values of the `continent` column. */
    public const CONTINENTS = [
        'AF' => 'Afrique', 'EU' => 'Europe', 'AS' => 'Asie',
        'NA' => 'Amérique du Nord', 'SA' => 'Amérique du Sud', 'OC' => 'Océanie',
    ];

    /** Where the world map puts each continent: its centre, and the zoom that shows it whole. */
    public const CONTINENT_POSITIONS = [
        'AF' => ['lat' => 3.0, 'lng' => 19.0, 'zoom' => 3], 'EU' => ['lat' => 50.0, 'lng' => 12.0, 'zoom' => 4],
        'AS' => ['lat' => 35.0, 'lng' => 88.0, 'zoom' => 3], 'NA' => ['lat' => 46.0, 'lng' => -98.0, 'zoom' => 3],
        'SA' => ['lat' => -20.0, 'lng' => -60.0, 'zoom' => 3], 'OC' => ['lat' => -25.0, 'lng' => 140.0, 'zoom' => 4],
    ];

    public function fields(): array
    {
        return [
            new Field('iso2', 'Code', unique: true, listed: true, pattern: ['/^[A-Z]{2}$/', 'Le code a deux lettres majuscules, par exemple FR.'], max: 2, hint: 'Le code ISO à deux lettres.'),
            new Field('name', 'Nom', max: 100, listed: true),
            new Field('continent', 'Continent', 'choice', options: self::CONTINENTS, listed: true),
            new Field('lat', 'Latitude du centre', 'decimal', min: -90, max: 90, hint: 'La position du pays sur la carte.'),
            new Field('lng', 'Longitude du centre', 'decimal', min: -180, max: 180),
        ];
    }

    /** The map and its filter recognise Algeria by its code. */
    protected function conflicts(array $values, ?int $id): array
    {
        return $id !== null && $values['iso2'] !== self::ALGERIA && $this->find($id)['iso2'] === self::ALGERIA
            ? ['iso2' => 'Le code de l\'Algérie ne change pas : la carte s\'en sert.'] : [];
    }

    /** Projects have a country through their partners, so a partner there is enough to keep it. */
    protected function usages(): array
    {
        return [['SELECT COUNT(*) FROM `partner` WHERE `country_id` = ? AND `deleted_at` IS NULL', 'partenaire', 'partenaires']];
    }

    /**
     * The countries not logically deleted, as id => name.
     *
     * @return array<int, string>
     */
    public function options(): array
    {
        $options = [];
        foreach ($this->db->query('SELECT `id`, `name` FROM `country` WHERE `deleted_at` IS NULL ORDER BY `name`') as $r) {
            $options[(int) $r['id']] = $r['name'];
        }
        return $options;
    }
}
