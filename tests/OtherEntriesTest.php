<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/** The admin reviews what holders typed under "Other" (unlisted calls, failure causes) and turns it into reference entries. */
final class OtherEntriesTest extends TestCase
{
    /** Seeded: programs 3 (PHC Tassili), 4 (PRFU), 5 (Horizon Europe); call 9 (PRFU 2026); causes 1 (eligibility), 2 (partners), 3 (deadlines, not for a refusal), 7 (Other). */
    private const ADMIN = 1;
    private const PRFU = 4;
    private const HORIZON = 5;
    private const OTHER = 7;

    private function actAsAdmin(): void
    {
        $this->actingAs(self::ADMIN, 'admin', 'admin');
    }

    private function route(string $action, string $kind, array $more = []): array
    {
        return ['controller' => 'other', 'action' => $action, 'kind' => $kind] + $more;
    }

    /** The groups listed, as "text" => count, in the order of the page. */
    private function groups(string $kind): array
    {
        $response = $this->get($this->route('index', $kind));
        $this->assertStatus(200, $response);
        preg_match_all('#<tr><td>([^<]*)</td><td>(\d+)</td>#', $response->body, $found);
        return array_combine(array_map('html_entity_decode', $found[1]), array_map('intval', $found[2]));
    }

    /** The route parameter naming the group whose text is $text. */
    private function group(string $kind, string $text): string
    {
        $body = $this->get($this->route('index', $kind))->body;
        $this->assertTrue(preg_match('#<tr><td>' . preg_quote(htmlspecialchars($text, ENT_QUOTES), '#') . '</td>.*?group=([0-9a-f]+)#s', $body, $found) === 1, "Groupe « $text » introuvable.");
        return $found[1];
    }

    private function row(string $sql): array|false
    {
        return $this->db->query($sql)->fetch();
    }

    private function auditCount(): int
    {
        return $this->row('SELECT COUNT(*) AS `n` FROM `audit_log`')['n'];
    }

    /** The audit entries of one record, their JSON decoded. */
    private function auditOf(string $type, int $id): array
    {
        $rows = $this->db->query("SELECT `action`, `account_id`, `old_values`, `new_values` FROM `audit_log` WHERE `entity_type` = '$type' AND `entity_id` = $id ORDER BY `id`")->fetchAll();
        return array_map(fn(array $r) => [$r['action'], $r['account_id'], json_decode((string) $r['old_values'], true), json_decode((string) $r['new_values'], true)], $rows);
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    private function insertProject(array $values = []): int
    {
        return $this->insert('project', $values + ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet témoin', 'scope' => 'national', 'project_type_id' => 1]);
    }

    private function projectWithCall(string $name, ?int $program = self::PRFU, array $more = []): int
    {
        return $this->insertProject($more + ['other_call_name' => $name, 'program_id' => $program]);
    }

    private function project(int $id): array
    {
        $row = $this->row("SELECT `call_id`, `program_id`, `other_call_name` FROM `project` WHERE `id` = $id");
        return [$row['call_id'], $row['program_id'], $row['other_call_name']];
    }

    /** A refused project with the "Other" cause, and other causes when given. */
    private function refusal(string $text, bool $primary = true, array $causes = []): int
    {
        $id = $this->insertProject(['status' => 'refused']);
        $this->insert('project_failure_cause', ['project_id' => $id, 'cause_id' => self::OTHER, 'context' => 'refusal', 'is_primary' => $primary ? 1 : 0, 'other_text' => $text]);
        foreach ($causes as $cause => $isPrimary) {
            $this->insert('project_failure_cause', ['project_id' => $id, 'cause_id' => $cause, 'context' => 'refusal', 'is_primary' => $isPrimary]);
        }
        return $id;
    }

    private function abandonment(string $text): int
    {
        $id = $this->insert('intention', ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Intention témoin', 'idea' => 'x', 'status' => 'abandoned', 'abandoned_at' => '2026-11-01 10:00:00']);
        $this->insert('intention_failure_cause', ['intention_id' => $id, 'cause_id' => self::OTHER, 'is_primary' => 1, 'other_text' => $text]);
        return $id;
    }

    /** @return array<int, array{0: int, 1: ?string}> cause id => [is primary, free text] */
    private function causesOf(string $table, string $column, int $id): array
    {
        $causes = [];
        foreach ($this->db->query("SELECT `cause_id`, `is_primary`, `other_text` FROM `$table` WHERE `$column` = $id ORDER BY `cause_id`") as $r) {
            $causes[$r['cause_id']] = [$r['is_primary'], $r['other_text']];
        }
        return $causes;
    }

    private function callForm(array $more = []): array
    {
        return $more + ['program_id' => (string) self::PRFU, 'title' => 'PRFU : campagne 2028', 'year' => '2028', 'opens_at' => '', 'deadline' => '2028-05-31', 'results_expected_at' => '', 'description' => ''];
    }

    private function causeForm(array $more = []): array
    {
        return $more + ['code' => 'ethics', 'label' => 'Avis éthique', 'description' => '', 'applies_abandon' => '1', 'applies_refusal' => '1'];
    }

    // ---------------------------------------------------------------
    // The groups
    // ---------------------------------------------------------------

    public function test_the_call_names_are_grouped_however_they_are_written_the_most_frequent_first(): void
    {
        $this->projectWithCall('Prima 2027');
        foreach (['PRFU 2028', 'prfu  2028', 'PRFU-2028', 'PRFU 2028'] as $name) {
            $this->projectWithCall($name);
        }
        $this->projectWithCall('Prima 2027', null, ['archived_at' => '2026-11-01 10:00:00']);
        $this->projectWithCall('Appel de l\'université');
        $this->insertProject(['program_id' => self::PRFU, 'call_id' => 9]);
        $this->actAsAdmin();

        $this->assertSame(['PRFU 2028' => 4, 'Prima 2027' => 2, 'Appel de l\'université' => 1], $this->groups('call'));
    }

    public function test_of_two_spellings_as_frequent_the_one_with_a_capital_names_the_group(): void
    {
        $this->projectWithCall('prima 2027');
        $this->projectWithCall('Prima 2027');
        $this->actAsAdmin();

        $this->assertSame(['Prima 2027' => 2], $this->groups('call'));
    }

    public function test_the_other_causes_are_grouped_across_abandonments_archives_and_refusals(): void
    {
        $this->refusal('Avis éthique défavorable');
        $this->abandonment('avis ethique défavorable !');
        $archived = $this->insertProject(['archived_at' => '2026-11-01 10:00:00']);
        $this->insert('project_failure_cause', ['project_id' => $archived, 'cause_id' => self::OTHER, 'context' => 'non_submission', 'is_primary' => 1, 'other_text' => 'Départ du porteur']);
        $this->actAsAdmin();

        $this->assertSame([2, 1], array_values($this->groups('cause')));
        $this->assertSame(1, $this->groups('cause')['Départ du porteur']);
    }

    // ---------------------------------------------------------------
    // Calls
    // ---------------------------------------------------------------

    public function test_the_admin_creates_a_call_from_a_group_and_its_projects_are_relinked(): void
    {
        $draft = $this->projectWithCall('PRFU 2028', more: ['updated_at' => '2026-09-01 10:00:00']);
        $noProgram = $this->projectWithCall('prfu 2028', null);
        $submitted = $this->projectWithCall('PRFU 2028', more: ['status' => 'submitted', 'submitted_at' => '2026-11-01']);
        $otherProgram = $this->projectWithCall('PRFU 2028', self::HORIZON);
        $otherName = $this->projectWithCall('Prima 2027');
        $this->actAsAdmin();
        $create = $this->route('create', 'call', ['group' => $this->group('call', 'PRFU 2028')]);

        $page = $this->get($create);
        $this->assertStatus(200, $page);
        foreach (['value="PRFU 2028"', 'value="2028"', '<option value="4" selected>', "action=show&amp;id=$draft\"", 'Projet témoin'] as $prefilled) {
            $this->assertSee($prefilled, $page);
        }
        $this->assertRedirect('index.php?controller=other&action=index&kind=call', $this->post($create, $this->callForm()));

        $call = $this->row("SELECT * FROM `call` WHERE `title` = 'PRFU : campagne 2028'");
        $this->assertSame([self::PRFU, self::ADMIN], [$call['program_id'], $call['created_by']]);
        // A project without a program takes the call's, as when a holder chooses a call.
        foreach ([$draft, $noProgram, $submitted] as $id) {
            $this->assertSame([$call['id'], self::PRFU, null], $this->project($id));
        }
        $this->assertSame('2026-09-01 10:00:00', $this->row("SELECT `updated_at` FROM `project` WHERE `id` = $draft")['updated_at']);
        // A project of another program cannot have this call.
        $this->assertSame([null, self::HORIZON, 'PRFU 2028'], $this->project($otherProgram));
        $this->assertSame([null, self::PRFU, 'Prima 2027'], $this->project($otherName));
        $this->assertSame(['create'], array_column($this->auditOf('call', $call['id']), 0));
        $this->assertSame([['update', self::ADMIN, ['call_id' => null, 'program_id' => null, 'other_call_name' => 'prfu 2028'], ['call_id' => $call['id'], 'program_id' => self::PRFU, 'other_call_name' => null]]], $this->auditOf('project', $noProgram));
        $this->assertSee('3 dossiers rattachés, 1 laissé tel quel', $this->get());
        $this->assertSame(['PRFU 2028' => 1, 'Prima 2027' => 1], $this->groups('call'));
    }

    public function test_a_call_no_project_of_the_group_can_have_is_not_created(): void
    {
        $project = $this->projectWithCall('PRFU 2028');
        $this->actAsAdmin();
        $create = $this->route('create', 'call', ['group' => $this->group('call', 'PRFU 2028')]);
        $before = $this->auditCount();

        $refused = $this->post($create, $this->callForm(['program_id' => (string) self::HORIZON]));
        $this->assertStatus(422, $refused);
        $this->assertSee('id="program_id-error"', $refused);
        $invalid = $this->post($create, $this->callForm(['title' => '']));
        $this->assertStatus(422, $invalid);
        $this->assertSee('id="title-error"', $invalid);

        $this->assertSame([null, self::PRFU, 'PRFU 2028'], $this->project($project));
        $this->assertSame($before, $this->auditCount());
    }

    public function test_a_group_is_linked_to_a_call_that_exists_already(): void
    {
        $project = $this->projectWithCall('Campagne PRFU de 2026');
        $this->actAsAdmin();
        $group = ['group' => $this->group('call', 'Campagne PRFU de 2026')];
        $page = $this->get($this->route('create', 'call', $group));
        $this->assertSee('PRFU : campagne 2026', $page);
        $this->assertDontSee('<option value="3">PHC Tassili : appel 2027', $page); // another program's call

        foreach (['', '3', '11', '999'] as $target) {
            $this->assertStatus(422, $this->post($this->route('link', 'call', $group), ['target' => $target]));
        }
        $this->assertRedirect('index.php?controller=other&action=index&kind=call', $this->post($this->route('link', 'call', $group), ['target' => '9']));

        $this->assertSame([9, self::PRFU, null], $this->project($project));
        $this->assertSame([], $this->groups('call'));
    }

    // ---------------------------------------------------------------
    // Causes
    // ---------------------------------------------------------------

    public function test_the_admin_creates_a_cause_from_a_group_and_its_records_are_relinked(): void
    {
        $refused = $this->refusal('Avis éthique', true, [1 => 0]);
        $abandoned = $this->abandonment('avis ethique');
        $archived = $this->insertProject(['archived_at' => '2026-11-01 10:00:00']);
        $this->insert('project_failure_cause', ['project_id' => $archived, 'cause_id' => self::OTHER, 'context' => 'non_submission', 'is_primary' => 1, 'other_text' => 'Avis éthique']);
        $elsewhere = $this->refusal('Autre chose');
        $this->actAsAdmin();
        $create = $this->route('create', 'cause', ['group' => $this->group('cause', 'Avis éthique')]);
        $page = $this->get($create);
        $this->assertSee('value="Avis éthique"', $page);
        $this->assertSee('value="avis_ethique"', $page);

        // The new cause is not for never-submitted projects: that record keeps its text.
        $this->assertStatus(302, $this->post($create, $this->causeForm()));

        $cause = $this->row("SELECT `id` FROM `failure_cause` WHERE `code` = 'ethics'")['id'];
        $this->assertSame([1 => [0, null], $cause => [1, null]], $this->causesOf('project_failure_cause', 'project_id', $refused));
        $this->assertSame([$cause => [1, null]], $this->causesOf('intention_failure_cause', 'intention_id', $abandoned));
        $this->assertSame([self::OTHER => [1, 'Avis éthique']], $this->causesOf('project_failure_cause', 'project_id', $archived));
        $this->assertSame([self::OTHER => [1, 'Autre chose']], $this->causesOf('project_failure_cause', 'project_id', $elsewhere));
        $this->assertSame([[
            'update', self::ADMIN,
            ['context' => 'refusal', 'causes' => [1, self::OTHER], 'primary_cause' => self::OTHER, 'other_text' => 'Avis éthique'],
            ['context' => 'refusal', 'causes' => [1, $cause], 'primary_cause' => $cause, 'other_text' => null],
        ]], $this->auditOf('project', $refused));
        $this->assertSame('update', $this->auditOf('intention', $abandoned)[0][0]);
        // The analysis now names it.
        $this->assertSee('Avis éthique', $this->get(['controller' => 'analysis', 'action' => 'causes']));
    }

    public function test_a_cause_that_fits_no_record_of_the_group_is_not_created(): void
    {
        $refused = $this->refusal('Avis éthique');
        $this->actAsAdmin();
        $create = $this->route('create', 'cause', ['group' => $this->group('cause', 'Avis éthique')]);
        $before = $this->auditCount();

        $this->assertStatus(422, $this->post($create, $this->causeForm(['applies_refusal' => ''])));
        $this->assertStatus(422, $this->post($create, $this->causeForm(['code' => 'budget'])));

        $this->assertSame([self::OTHER => [1, 'Avis éthique']], $this->causesOf('project_failure_cause', 'project_id', $refused));
        $this->assertSame($before, $this->auditCount());
    }

    public function test_a_record_that_already_has_the_cause_keeps_it_once_and_primary_if_the_text_was(): void
    {
        $textWasPrimary = $this->refusal('Pas de partenaire', true, [2 => 0, 1 => 0]);
        $textWasSecondary = $this->refusal('Pas de partenaire', false, [2 => 1]);
        $abandoned = $this->abandonment('pas de partenaire');
        $this->insert('intention_failure_cause', ['intention_id' => $abandoned, 'cause_id' => 2, 'is_primary' => 0]);
        $this->actAsAdmin();
        $link = $this->route('link', 'cause', ['group' => $this->group('cause', 'Pas de partenaire')]);

        // The "Other" cause itself, and one that is never chosen for a refusal or missing here.
        foreach ([(string) self::OTHER, '999'] as $target) {
            $this->assertStatus(422, $this->post($link, ['target' => $target]));
        }
        $this->assertStatus(302, $this->post($link, ['target' => '2']));

        $this->assertSame([1 => [0, null], 2 => [1, null]], $this->causesOf('project_failure_cause', 'project_id', $textWasPrimary));
        $this->assertSame([2 => [1, null]], $this->causesOf('project_failure_cause', 'project_id', $textWasSecondary));
        $this->assertSame([2 => [1, null]], $this->causesOf('intention_failure_cause', 'intention_id', $abandoned));
        $this->assertSame([], $this->groups('cause'));
        // The log says which causes the project had, and that another one is now the primary one.
        $this->assertSame([[
            'update', self::ADMIN,
            ['context' => 'refusal', 'causes' => [1, 2, self::OTHER], 'primary_cause' => self::OTHER, 'other_text' => 'Pas de partenaire'],
            ['context' => 'refusal', 'causes' => [1, 2], 'primary_cause' => 2, 'other_text' => null],
        ]], $this->auditOf('project', $textWasPrimary));
    }

    public function test_the_offered_causes_apply_where_the_text_was_written(): void
    {
        $this->refusal('Trop tard');
        $this->actAsAdmin();
        $group = ['group' => $this->group('cause', 'Trop tard')];

        $page = $this->get($this->route('create', 'cause', $group));

        $this->assertDontSee('<option value="3">', $page); // « Délais » is never a cause of refusal
        $this->assertStatus(422, $this->post($this->route('link', 'cause', $group), ['target' => '3']));
    }

    // ---------------------------------------------------------------
    // Access
    // ---------------------------------------------------------------

    public function test_only_the_admin_roles_review_the_other_entries(): void
    {
        $this->projectWithCall('PRFU 2028');
        $this->actAsAdmin();
        $group = ['group' => $this->group('call', 'PRFU 2028')];
        $this->assertSee('href="index.php?controller=other&amp;action=index"', $this->get());
        foreach ([[2, 'user', 'holder', 1], [3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null]] as [$id, $username, $role, $institution]) {
            $this->actingAs($id, $username, $role, $institution);
            $this->assertStatus(403, $this->get($this->route('index', 'call')));
            $this->assertStatus(403, $this->post($this->route('create', 'call', $group), $this->callForm()));
            $this->assertStatus(403, $this->post($this->route('link', 'call', $group), ['target' => '9']));
        }
    }

    public function test_an_unknown_kind_or_group_is_a_404(): void
    {
        $this->actAsAdmin();
        $this->assertStatus(404, $this->get($this->route('index', 'region')));
        $this->assertStatus(404, $this->get($this->route('create', 'call', ['group' => 'abc'])));
        $this->assertStatus(404, $this->post($this->route('link', 'cause', ['group' => 'abc']), ['target' => '2']));
    }
}
