<?php
declare(strict_types=1);

namespace Tests;

use App\Models\Partner;
use Tests\Support\TestCase;

/** A holder finds partners by name, adds them to an editable project as coordinator or partner, and cannot duplicate one. */
final class PartnersTest extends TestCase
{
    private const SEARCH = ['controller' => 'partner', 'action' => 'search'];

    /** Seeded: holder 2 belongs to institution 1. Countries: 1 Algérie, 18 Suède, 5 France. Partner 7 is Lund University (Suède), 1 Sorbonne (France). */
    private const HOLDER = 2;
    private const SWEDEN = 18;
    private const FRANCE = 5;
    private const LUND = 7;
    private const SORBONNE = 1;

    private function actAsHolder(): void
    {
        $this->actingAs(self::HOLDER, 'user', 'holder', 1);
    }

    private function url(string $action, int $project, array $more = []): array
    {
        return ['controller' => 'project', 'action' => $action, 'id' => (string) $project] + $more;
    }

    private function insertProject(string $status = 'draft', int $holder = self::HOLDER): int
    {
        $this->db->prepare(
            'INSERT INTO `project` (`holder_id`, `institution_id`, `title`, `scope`, `project_type_id`, `status`, `created_at`)
             VALUES (?, 1, \'Projet\', \'international\', 1, ?, \'2026-11-01 10:00:00\')'
        )->execute([$holder, $status]);
        return (int) $this->db->lastInsertId();
    }

    /** @return array<int, array<string, mixed>> */
    private function found(string $q, ?int $country = null): array
    {
        $response = $this->get(self::SEARCH + ['q' => $q] + ($country === null ? [] : ['country_id' => (string) $country]));
        $this->assertStatus(200, $response);
        return json_decode($response->body, true);
    }

    private function links(int $project): array
    {
        return $this->db->query("SELECT `partner_id`, `role` FROM `project_partner` WHERE `project_id` = $project ORDER BY `partner_id`")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    private function newPartner(array $more = []): array
    {
        return $more + ['name' => 'Université de Gand', 'country_create' => '9', 'city' => 'Gand', 'type' => 'university', 'website' => '', 'new_role' => 'partner'];
    }

    // ---------------------------------------------------------------
    // The normaliser and the search
    // ---------------------------------------------------------------

    public function test_the_normaliser_ignores_case_accents_punctuation_and_filler_words(): void
    {
        $this->assertSame('lund', Partner::normalise('Lund University'));
        $this->assertSame('lund', Partner::normalise('Université de Lund'));
        $this->assertSame('sao paulo', Partner::normalise('  UNIVERSIDADE DE São-Paulo!'));
        $this->assertSame('alger', Partner::normalise("Université d'Alger"));
    }

    public function test_every_seeded_partner_is_stored_normalised(): void
    {
        foreach ($this->db->query('SELECT `name`, `normalized_name` FROM `partner`')->fetchAll() as $row) {
            $this->assertSame(Partner::normalise($row['name']), $row['normalized_name'], $row['name']);
        }
    }

    public function test_the_search_finds_a_partner_whichever_way_the_name_is_written(): void
    {
        $this->actAsHolder();

        foreach (['Lund University', 'Université de Lund', 'lun'] as $typed) {
            $found = $this->found($typed, self::SWEDEN);
            $this->assertSame(1, count($found), $typed);
            $this->assertSame(self::LUND, $found[0]['id']);
        }
    }

    public function test_the_search_stays_in_the_chosen_country_and_skips_deleted_partners(): void
    {
        $this->actAsHolder();

        $this->assertSame([], $this->found('Lund', self::FRANCE));
        $this->assertSame(1, count($this->found('Lund')));
        $this->db->exec('UPDATE `partner` SET `deleted_at` = NOW() WHERE `id` = ' . self::LUND);
        $this->assertSame([], $this->found('Lund'));
        $this->assertSame([], $this->found('University'));
    }

    public function test_the_search_is_for_holders_and_their_managers_only(): void
    {
        $this->assertStatus(302, $this->get(self::SEARCH + ['q' => 'lund']));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertStatus(403, $this->get(self::SEARCH + ['q' => 'lund']));
    }

    // ---------------------------------------------------------------
    // Adding and removing
    // ---------------------------------------------------------------

    public function test_a_holder_adds_and_removes_a_partner_and_it_is_audited(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();

        $this->assertStatus(302, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'coordinator']));
        $this->assertSame([self::LUND => 'coordinator'], $this->links($project));
        $this->assertSee('Lund University', $this->get($this->url('partners', $project)));

        $this->assertStatus(302, $this->post($this->url('partner_remove', $project, ['partner_id' => (string) self::LUND])));
        $this->assertSame([], $this->links($project));

        $audit = $this->db->query("SELECT `action` FROM `audit_log` WHERE `entity_type` = 'project_partner' ORDER BY `id`")->fetchAll(\PDO::FETCH_COLUMN);
        $this->assertSame(['create', 'delete'], $audit);
    }

    public function test_a_project_has_at_most_one_coordinator(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject('preparation');
        $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'coordinator']);

        $response = $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::SORBONNE, 'role' => 'coordinator']);

        $this->assertStatus(422, $response);
        $this->assertSee('déjà un coordinateur', $response);
        $this->assertSame([self::LUND => 'coordinator'], $this->links($project));
        $this->assertStatus(302, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::SORBONNE, 'role' => 'partner']));
    }

    public function test_the_same_partner_is_not_added_twice_nor_a_deleted_one_added(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();
        $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'partner']);

        $this->assertStatus(422, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'partner']));
        $this->db->exec('UPDATE `partner` SET `deleted_at` = NOW() WHERE `id` = ' . self::SORBONNE);
        $this->assertStatus(422, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::SORBONNE, 'role' => 'partner']));
        $this->assertStatus(422, $this->post($this->url('partner_add', $project), ['role' => 'partner']));
        $this->assertSame([self::LUND => 'partner'], $this->links($project));
    }

    public function test_partners_cannot_change_once_the_project_is_submitted(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();
        $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'partner']);
        $this->db->exec("UPDATE `project` SET `status` = 'submitted' WHERE `id` = $project");

        $this->assertStatus(409, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::SORBONNE, 'role' => 'partner']));
        $this->assertStatus(409, $this->post($this->url('partner_create', $project), $this->newPartner()));
        $this->assertStatus(409, $this->post($this->url('partner_remove', $project, ['partner_id' => (string) self::LUND])));

        $this->assertSame([self::LUND => 'partner'], $this->links($project));
        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `partner` WHERE `name` = 'Université de Gand'")->fetchColumn());
        $this->assertStatus(200, $this->get($this->url('partners', $project)));
    }

    public function test_only_the_owner_reaches_the_partners_of_a_project(): void
    {
        $this->db->exec("INSERT INTO `account` (`username`, `email`, `password_hash`, `full_name`, `role`, `institution_id`, `status`) VALUES ('autre', 'autre@example.org', 'x', 'Autre', 'holder', 1, 'active')");
        $project = $this->insertProject('draft', (int) $this->db->lastInsertId());
        $this->actAsHolder();

        $this->assertStatus(403, $this->get($this->url('partners', $project)));
        $this->assertStatus(403, $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'partner']));
        $this->assertSame([], $this->links($project));
    }

    // ---------------------------------------------------------------
    // Creating
    // ---------------------------------------------------------------

    public function test_a_new_partner_is_created_normalised_and_added(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();

        $this->assertStatus(302, $this->post($this->url('partner_create', $project), $this->newPartner(['new_role' => 'coordinator', 'website' => 'https://www.ugent.be'])));

        $row = $this->db->query("SELECT * FROM `partner` WHERE `name` = 'Université de Gand'")->fetch();
        $this->assertSame('gand', $row['normalized_name']);
        $this->assertSame(9, (int) $row['country_id']);
        $this->assertSame(self::HOLDER, (int) $row['created_by']);
        $this->assertSame([(int) $row['id'] => 'coordinator'], $this->links($project));
        $audit = $this->db->query("SELECT COUNT(*) FROM `audit_log` WHERE `entity_type` = 'partner' AND `action` = 'create'")->fetchColumn();
        $this->assertSame(1, (int) $audit);
    }

    public function test_a_partner_that_already_exists_in_the_country_is_refused_and_offered(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();

        $response = $this->post($this->url('partner_create', $project), $this->newPartner(['name' => 'Université de Lund', 'country_create' => (string) self::SWEDEN, 'city' => 'Lund']));

        $this->assertStatus(422, $response);
        $this->assertSee('existe déjà', $response);
        $this->assertSee('name="partner_id" value="' . self::LUND . '"', $response);
        $this->assertSame(1, (int) $this->db->query("SELECT COUNT(*) FROM `partner` WHERE `normalized_name` = 'lund'")->fetchColumn());
        $this->assertSame([], $this->links($project));
    }

    public function test_a_deleted_partner_still_blocks_its_name_with_a_message_not_a_crash(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();
        $this->db->exec('UPDATE `partner` SET `deleted_at` = NOW() WHERE `id` = ' . self::LUND);

        $response = $this->post($this->url('partner_create', $project), $this->newPartner(['name' => 'Université de Lund', 'country_create' => (string) self::SWEDEN, 'city' => 'Lund']));

        $this->assertStatus(422, $response);
        $this->assertSee('retiré de la plateforme', $response);
    }

    public function test_a_name_in_another_alphabet_is_a_valid_partner_name(): void
    {
        $this->assertSame('清华大学', Partner::normalise('清华大学'));
    }

    public function test_the_same_name_in_another_country_is_a_different_partner(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();

        $this->assertStatus(302, $this->post($this->url('partner_create', $project), $this->newPartner(['name' => 'Lund University', 'country_create' => (string) self::FRANCE])));
        $this->assertSame(2, (int) $this->db->query("SELECT COUNT(*) FROM `partner` WHERE `normalized_name` = 'lund'")->fetchColumn());
    }

    public function test_a_new_partner_is_checked_and_a_refused_second_coordinator_creates_nothing(): void
    {
        $this->actAsHolder();
        $project = $this->insertProject();
        $this->post($this->url('partner_add', $project), ['partner_id' => (string) self::LUND, 'role' => 'coordinator']);

        foreach ([['name' => ''], ['name' => 'University of'], ['country_create' => '999'], ['city' => ''], ['type' => 'x'], ['website' => 'javascript:alert(1)']] as $bad) {
            $this->assertStatus(422, $this->post($this->url('partner_create', $project), $this->newPartner($bad)));
        }
        $this->assertStatus(422, $this->post($this->url('partner_create', $project), $this->newPartner(['new_role' => 'coordinator'])));

        $this->assertSame(0, (int) $this->db->query("SELECT COUNT(*) FROM `partner` WHERE `name` = 'Université de Gand'")->fetchColumn());
    }

    public function test_the_seed_has_partners_on_several_continents_and_an_algerian_one(): void
    {
        $continents = (int) $this->db->query('SELECT COUNT(DISTINCT c.`continent`) FROM `partner` p JOIN `country` c ON c.`id` = p.`country_id`')->fetchColumn();
        $algerian = (int) $this->db->query("SELECT COUNT(*) FROM `partner` p JOIN `country` c ON c.`id` = p.`country_id` WHERE c.`iso2` = 'DZ'")->fetchColumn();

        $this->assertTrue($continents >= 5, "Partenaires sur $continents continent(s) seulement.");
        $this->assertTrue($algerian >= 1, 'Aucun partenaire algérien.');
    }
}
