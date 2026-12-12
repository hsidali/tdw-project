<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The reference data the seed must provide (checked in the database). */
final class SeedDataTest extends TestCase
{
    private const REFERENCE_TABLES = [
        'region', 'wilaya', 'institution', 'country', 'funding_program', 'call', 'project_type', 'failure_cause',
    ];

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

    public function test_accounts_and_audit_log_have_at_least_three_rows(): void
    {
        foreach (['account', 'audit_log'] as $table) {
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

    private function count(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }
}
