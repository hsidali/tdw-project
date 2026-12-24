<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;
use Tests\Support\TestDatabase;

/** What sql/seed.sql must provide: the reference data, then the demo data, which only this test loads. */
final class SeedDataTest extends TestCase
{
    private const REFERENCE_TABLES = [
        'region', 'wilaya', 'institution', 'country', 'funding_program', 'call', 'project_type', 'failure_cause',
    ];

    /** No declaration may be dated after the day of the demo. */
    private const DEMO_DAY = '2027-01-17';

    public function setUp(): void
    {
        parent::setUp();
        TestDatabase::loadDemo($this->db);
        $this->clock->set(self::DEMO_DAY . ' 10:00:00');
    }

    public function test_every_reference_table_has_at_least_three_live_rows(): void
    {
        foreach (self::REFERENCE_TABLES as $table) {
            $count = $this->count("SELECT COUNT(*) FROM `$table` WHERE `deleted_at` IS NULL");
            $this->assertTrue($count >= 3, "La table $table n'a que $count ligne(s) non supprimée(s).");
        }
    }

    public function test_every_reference_table_has_logical_deletion_columns(): void
    {
        foreach (self::REFERENCE_TABLES as $table) {
            $columns = $this->db->query("SHOW COLUMNS FROM `$table`")->fetchAll(\PDO::FETCH_COLUMN);
            $this->assertTrue(
                in_array('deleted_at', $columns, true) && in_array('deleted_by', $columns, true),
                "La table $table n'a pas deleted_at et deleted_by."
            );
        }
    }

    public function test_institutions_are_spread_across_at_least_three_regions(): void
    {
        $regions = $this->count('SELECT COUNT(DISTINCT `region_id`) FROM `institution` WHERE `deleted_at` IS NULL');

        $this->assertTrue($regions >= 3, "Établissements répartis sur $regions région(s) seulement.");
    }

    public function test_the_programs_of_the_brief_are_seeded_with_their_budget_rule(): void
    {
        $modes = $this->db->query('SELECT `acronym`, `budget_mode` FROM `funding_program`')->fetchAll(\PDO::FETCH_KEY_PAIR);

        foreach (['KA171' => 'none', 'EMJM' => 'none', 'PHC Tassili' => 'estimate', 'PRFU' => 'estimate', 'HE' => 'estimate'] as $acronym => $mode) {
            $this->assertSame($mode, $modes[$acronym] ?? null, "Programme $acronym.");
        }
    }

    public function test_calls_mix_open_closed_and_no_deadline_on_demo_day(): void
    {
        $day = '2027-01-17';
        $live = 'FROM `call` WHERE `deleted_at` IS NULL AND ';

        $this->assertTrue($this->count("SELECT COUNT(*) $live `deadline` >= '$day'") >= 1, 'Aucun appel ouvert daté.');
        $this->assertTrue($this->count("SELECT COUNT(*) $live `deadline` < '$day'") >= 1, 'Aucun appel clos.');
        $this->assertTrue($this->count("SELECT COUNT(*) $live `deadline` IS NULL") >= 1, 'Aucun appel sans date limite.');
    }

    public function test_the_six_failure_causes_of_the_brief_and_other_are_seeded(): void
    {
        $codes = $this->db->query('SELECT `code` FROM `failure_cause` WHERE `deleted_at` IS NULL')->fetchAll(\PDO::FETCH_COLUMN);

        foreach (['eligibility', 'partners', 'deadlines', 'budget', 'scientific_quality', 'evaluation_criteria', 'other'] as $code) {
            $this->assertTrue(in_array($code, $codes, true), "Cause d'échec $code absente.");
        }
        $this->assertSame(1, $this->count('SELECT COUNT(*) FROM `failure_cause` WHERE `is_other` = 1'), 'Une seule cause « Autre ».');
    }

    public function test_every_table_has_at_least_three_rows(): void
    {
        foreach ($this->db->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN) as $table) {
            $count = $this->count("SELECT COUNT(*) FROM `$table`");
            $this->assertTrue($count >= 3, "La table $table n'a que $count ligne(s).");
        }
    }

    public function test_one_active_account_of_each_role_is_seeded(): void
    {
        $roles = $this->db->query("SELECT `role`, COUNT(*) FROM `account` WHERE `status` = 'active' AND `deleted_at` IS NULL GROUP BY `role`")->fetchAll(\PDO::FETCH_KEY_PAIR);

        foreach (['holder', 'manager', 'ministry', 'admin', 'superadmin'] as $role) {
            $this->assertTrue(($roles[$role] ?? 0) >= 1, "Aucun compte actif de rôle $role.");
        }
    }

    // ---------------------------------------------------------------
    // The demo data
    // ---------------------------------------------------------------

    public function test_holders_of_at_least_three_regions_have_intentions_and_projects(): void
    {
        $working = 'FROM `account` a JOIN `institution` i ON i.`id` = a.`institution_id`
            WHERE a.`role` = \'holder\' AND EXISTS (SELECT 1 FROM `intention` WHERE `holder_id` = a.`id`) AND EXISTS (SELECT 1 FROM `project` WHERE `holder_id` = a.`id`)';

        $this->assertTrue($this->count("SELECT COUNT(*) $working") >= 6, 'Trop peu de porteurs actifs.');
        $this->assertTrue($this->count("SELECT COUNT(DISTINCT i.`id`) $working") >= 3, 'Trop peu d\'établissements.');
        $this->assertTrue($this->count("SELECT COUNT(DISTINCT i.`region_id`) $working") >= 3, 'Trop peu de régions.');
        $this->assertSame(0, $this->count('SELECT COUNT(DISTINCT `holder_id`) FROM `project` WHERE `holder_id` NOT IN (SELECT `holder_id` FROM `intention`)'), 'Porteurs sans intention :');
    }

    public function test_every_situation_of_a_project_and_of_an_intention_is_shown(): void
    {
        foreach (['draft', 'preparation', 'submitted', 'evaluation', 'accepted', 'refused'] as $status) {
            $this->assertTrue($this->count("SELECT COUNT(*) FROM `project` WHERE `status` = '$status' AND `archived_at` IS NULL") >= 2, "Trop peu de projets actifs à l'état $status.");
        }
        foreach ([
            'projet archivé sans avoir été soumis' => "`project` WHERE `archived_at` IS NOT NULL AND `submitted_at` IS NULL",
            'projet archivé après une décision' => "`project` WHERE `archived_at` IS NOT NULL AND `decision_date` IS NOT NULL",
            'soumission annulée' => "`status_history` WHERE `action` = 'cancel_declaration'",
            'intention abandonnée' => "`intention` WHERE `status` = 'abandoned'",
            'intention archivée sans motif' => "`intention` WHERE `status` = 'open' AND `archived_at` IS NOT NULL",
            'intention ouverte' => "`intention` WHERE `status` = 'open' AND `archived_at` IS NULL",
        ] as $situation => $rows) {
            $this->assertTrue($this->count("SELECT COUNT(*) FROM $rows") >= 1, "Il manque : $situation.");
        }
    }

    /** A ranking says something when it has several causes and a clear first one. */
    public function test_the_failure_analysis_ranks_varied_causes(): void
    {
        $rankings = $this->json(['controller' => 'analysis', 'action' => 'causes'])['rankings'];

        foreach (['abandonment', 'non_submission', 'refusal'] as $context) {
            $counts = array_column($rankings[$context], 'count');
            $this->assertTrue(count($counts) >= 4, "Causes trop peu variées : $context.");
            $this->assertTrue($counts[0] > $counts[array_key_last($counts)], "Classement plat : $context.");
        }
        foreach (['comment', 'recommendation'] as $kind) {
            $this->assertTrue($this->count("SELECT COUNT(*) FROM `evaluation_feedback` WHERE `kind` = '$kind'") >= 3, "Trop peu de retours d'évaluateur : $kind.");
        }
    }

    public function test_the_map_shows_four_continents_and_several_partners_in_sweden(): void
    {
        $places = $this->json(['controller' => 'map', 'action' => 'places']);

        $this->assertTrue(count(array_filter($places['continents'], fn(array $c) => $c['partners'] > 0)) >= 4, 'Partenaires sur trop peu de continents.');
        $partners = array_column($places['countries'], 'partners', 'name');
        $this->assertTrue(($partners['Suède'] ?? 0) >= 3, 'La Suède n\'a pas assez de partenaires pour le zoom de la carte.');
    }

    public function test_every_kind_of_event_is_spread_over_three_years(): void
    {
        foreach (['intention' => 'created_at', 'project' => 'submitted_at', 'project ' => 'decision_date'] as $table => $column) {
            $years = $this->count('SELECT COUNT(DISTINCT YEAR(`' . $column . '`)) FROM `' . trim($table) . '`');
            $this->assertTrue($years >= 3, "$column : $years année(s) seulement.");
        }
        $this->assertSame(0, $this->count("SELECT COUNT(*) FROM `status_history` WHERE `event_date` > '" . self::DEMO_DAY . "'"), 'Événements dans le futur :');
    }

    public function test_help_requests_have_every_status(): void
    {
        foreach (['open', 'contacted', 'closed'] as $status) {
            $this->assertTrue($this->count("SELECT COUNT(*) FROM `help_request` WHERE `status` = '$status'") >= 2, "Trop peu de demandes : $status.");
        }
    }

    /** The demo data comes from real actions: each record has its history and its audit entry, in the order of time. */
    public function test_the_history_and_the_audit_log_agree_with_the_records(): void
    {
        foreach (['project', 'intention'] as $table) {
            $this->assertSame(0, $this->count("SELECT COUNT(*) FROM `$table` t WHERE t.`status` <> (SELECT h.`to_status` FROM `status_history` h WHERE h.`{$table}_id` = t.`id` ORDER BY h.`id` DESC LIMIT 1)"), "Historique différent de l'état ($table) :");
        }
        foreach (['project', 'intention', 'help_request', 'evaluation_feedback', 'project_document'] as $table) {
            $this->assertSame(0, $this->count("SELECT COUNT(*) FROM `$table` t WHERE NOT EXISTS (SELECT 1 FROM `audit_log` l WHERE l.`action` = 'create' AND l.`entity_type` = '$table' AND l.`entity_id` = t.`id`)"), "Sans entrée au journal ($table) :");
        }
        $this->assertSame(0, $this->count('SELECT COUNT(*) FROM (SELECT `created_at` < LAG(`created_at`) OVER (ORDER BY `id`) AS `back` FROM `audit_log`) l WHERE l.`back`'), 'Entrées du journal dans le désordre :');
    }

    public function test_every_demo_document_has_its_file(): void
    {
        foreach ($this->db->query('SELECT * FROM `project_document`')->fetchAll() as $document) {
            $path = dirname(__DIR__) . "/storage/uploads/projects/{$document['project_id']}/{$document['stored_name']}";
            $this->assertTrue(is_file($path), "Fichier absent : $path.");
            $this->assertSame((int) $document['size'], filesize($path), "Taille de $path.");
        }
    }

    public function test_the_passwords_given_in_the_readme_open_the_demo_accounts(): void
    {
        foreach (['user' => 'user', 'y.hamidi' => 'demo-2027', 'd.merabet' => 'demo-2027'] as $username => $password) {
            $this->session = [];
            $this->post(['controller' => 'auth', 'action' => 'login'], ['username' => $username, 'password' => $password]);
            $this->assertSame($username, $this->session['account']['username'] ?? null, 'Connexion :');
        }
    }

    /** Every page about a project or an intention writes its dates as 31/12/2026 (the date fields of the forms keep the browser's format). */
    public function test_no_page_shows_a_date_as_the_database_writes_it(): void
    {
        $pages = [['help', 'index', []]];
        foreach (['project', 'intention'] as $table) {
            foreach ($this->db->query("SELECT `id` FROM `$table` WHERE `institution_id` = 1")->fetchAll(\PDO::FETCH_COLUMN) as $id) {
                $pages[] = [$table, 'show', ['id' => (string) $id]];
            }
        }
        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertNoRawDate($pages);
        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertNoRawDate([['project', 'index', ['archived' => '1']], ['intention', 'index', ['archived' => '1']]]);
    }

    private function assertNoRawDate(array $pages): void
    {
        foreach ($pages as [$controller, $action, $query]) {
            $response = $this->get(['controller' => $controller, 'action' => $action] + $query);
            $this->assertStatus(200, $response);
            preg_match('/.{0,30}\d{4}-\d{2}-\d{2}/u', strip_tags($response->body), $m);
            $this->assertSame([], $m, "$controller/$action " . implode($query) . ' :');
        }
    }

    /** What the ministry gets from a JSON route. */
    private function json(array $query): array
    {
        $this->actingAs(4, 'ministry', 'ministry');
        return json_decode($this->get($query)->body, true, 512, JSON_THROW_ON_ERROR);
    }

    private function count(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }
}
