<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The admin merges duplicate calls and duplicate partners: everything goes to the one kept, the other is logically deleted. */
final class MergesTest extends TestCase
{
    /** Seeded: calls 1 and 7 (KA171, program 1), 5 and 9 (PRFU, program 4). Partners 7 Lund (Suède), 1 Sorbonne, 2 Munich. */
    private const ADMIN = 1;
    private const KEPT_CALL = 5;
    private const KEPT_PARTNER = 7;

    private function actAsAdmin(): void
    {
        $this->actingAs(self::ADMIN, 'admin', 'admin');
    }

    private function route(string $kind, array $more = []): array
    {
        return ['controller' => 'merge', 'action' => 'index', 'kind' => $kind] + $more;
    }

    private function merge(string $kind, int|string $keep, int|string $duplicate): \App\Core\Response
    {
        return $this->post($this->route($kind), ['keep' => (string) $keep, 'duplicate' => (string) $duplicate]);
    }

    private function row(string $sql): array|false
    {
        return $this->db->query($sql)->fetch();
    }

    /** @return array<int, array<string, mixed>> the audit entries written after entry $id, oldest first, their JSON decoded */
    private function auditAfter(int $id): array
    {
        $rows = $this->db->query("SELECT * FROM `audit_log` WHERE `id` > $id ORDER BY `id`")->fetchAll();
        return array_map(function (array $r): array {
            foreach (['old_values', 'new_values'] as $key) {
                $r[$key] = $r[$key] === null ? null : json_decode($r[$key], true);
            }
            return $r;
        }, $rows);
    }

    private function lastAuditId(): int
    {
        return (int) $this->row('SELECT MAX(`id`) AS `id` FROM `audit_log`')['id'];
    }

    private function insert(string $table, array $values): int
    {
        $this->db->prepare(
            "INSERT INTO `$table` (`" . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
        return (int) $this->db->lastInsertId();
    }

    private function insertCall(array $values = []): int
    {
        return $this->insert('call', $values + ['program_id' => 4, 'title' => 'PRFU 2027 (saisi deux fois)', 'year' => 2027]);
    }

    private function insertPartner(array $values = []): int
    {
        return $this->insert('partner', $values + ['name' => 'Lunds universitet', 'normalized_name' => 'lunds universitet', 'country_id' => 18, 'city' => 'Lund', 'type' => 'university']);
    }

    private function insertProject(array $values = []): int
    {
        return $this->insert('project', $values + ['holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet témoin', 'scope' => 'national', 'project_type_id' => 1]);
    }

    /** @return array<int, string> partner id => role */
    private function partnersOf(int $project): array
    {
        return $this->db->query("SELECT `partner_id`, `role` FROM `project_partner` WHERE `project_id` = $project ORDER BY `partner_id`")->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    // ---------------------------------------------------------------
    // Calls
    // ---------------------------------------------------------------

    public function test_merging_two_calls_moves_every_project_and_intention_and_deletes_the_duplicate(): void
    {
        $duplicate = $this->insertCall();
        $draft = $this->insertProject(['program_id' => 4, 'call_id' => $duplicate, 'updated_at' => '2026-09-01 10:00:00']);
        $submitted = $this->insertProject(['program_id' => 4, 'call_id' => $duplicate, 'status' => 'submitted', 'submitted_at' => '2026-11-01']);
        $archived = $this->insertProject(['program_id' => 4, 'call_id' => $duplicate, 'archived_at' => '2026-11-02 10:00:00']);
        $already = $this->insertProject(['program_id' => 4, 'call_id' => self::KEPT_CALL]);
        $elsewhere = $this->insertProject(['program_id' => 4, 'call_id' => 9]);
        $intention = $this->insert('intention', ['holder_id' => 2, 'institution_id' => 1, 'title' => 'I', 'idea' => 'x', 'call_id' => $duplicate]);
        $this->actAsAdmin();
        $before = $this->lastAuditId();

        $this->assertRedirect('index.php?controller=merge&action=index&kind=call', $this->merge('call', self::KEPT_CALL, $duplicate));

        $calls = $this->db->query('SELECT `id`, `call_id` FROM `project` ORDER BY `id`')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $this->assertSame([$draft => 5, $submitted => 5, $archived => 5, $already => 5, $elsewhere => 9], $calls);
        $this->assertSame(5, $this->row("SELECT `call_id` FROM `intention` WHERE `id` = $intention")['call_id']);
        // The holder did nothing: the follow-up list still sees a project quiet since September.
        $this->assertSame('2026-09-01 10:00:00', $this->row("SELECT `updated_at` FROM `project` WHERE `id` = $draft")['updated_at']);
        $deleted = $this->row("SELECT * FROM `call` WHERE `id` = $duplicate");
        $this->assertSame([$this->clock->now()->format('Y-m-d H:i:s'), self::ADMIN], [$deleted['deleted_at'], $deleted['deleted_by']]);
        $this->assertSame(null, $this->row('SELECT `deleted_at` FROM `call` WHERE `id` = 5')['deleted_at']);

        $audit = $this->auditAfter($before);
        $this->assertSame(
            [['update', 'project', $draft], ['update', 'project', $submitted], ['update', 'project', $archived], ['update', 'intention', $intention], ['soft_delete', 'call', $duplicate], ['merge', 'call', 5]],
            array_map(fn(array $r) => [$r['action'], $r['entity_type'], $r['entity_id']], $audit),
        );
        $this->assertSame([['call_id' => $duplicate], ['call_id' => 5]], [$audit[0]['old_values'], $audit[0]['new_values']]);
        $this->assertSame($duplicate, $audit[5]['new_values']['duplicate_id']);
    }

    public function test_calls_of_two_programs_are_not_merged(): void
    {
        $this->insertProject(['program_id' => 1, 'call_id' => 1]);
        $this->actAsAdmin();
        $before = $this->lastAuditId();

        $refused = $this->merge('call', self::KEPT_CALL, 1);

        $this->assertStatus(422, $refused);
        $this->assertSee('programme', $refused);
        $this->assertSame(null, $this->row('SELECT `deleted_at` FROM `call` WHERE `id` = 1')['deleted_at']);
        $this->assertSame([], $this->auditAfter($before));
    }

    // ---------------------------------------------------------------
    // Partners
    // ---------------------------------------------------------------

    public function test_merging_two_partners_moves_the_links_without_duplicating_one(): void
    {
        $duplicate = $this->insertPartner();
        [$onlyDuplicate, $both, $led, $onlyKept] = [$this->insertProject(), $this->insertProject(['status' => 'submitted']), $this->insertProject(), $this->insertProject()];
        foreach ([
            [$onlyDuplicate, $duplicate, 'coordinator'], [$onlyDuplicate, 2, 'partner'],
            [$both, $duplicate, 'partner'], [$both, self::KEPT_PARTNER, 'coordinator'],
            // The duplicate leads this project: once merged, the kept partner does.
            [$led, $duplicate, 'coordinator'], [$led, self::KEPT_PARTNER, 'partner'],
            [$onlyKept, self::KEPT_PARTNER, 'partner'],
        ] as [$project, $partner, $role]) {
            $this->insert('project_partner', ['project_id' => $project, 'partner_id' => $partner, 'role' => $role]);
        }
        $this->actAsAdmin();
        $before = $this->lastAuditId();

        $this->assertRedirect('index.php?controller=merge&action=index&kind=partner', $this->merge('partner', self::KEPT_PARTNER, $duplicate));

        $this->assertSame([2 => 'partner', self::KEPT_PARTNER => 'coordinator'], $this->partnersOf($onlyDuplicate));
        $this->assertSame([self::KEPT_PARTNER => 'coordinator'], $this->partnersOf($both));
        $this->assertSame([self::KEPT_PARTNER => 'coordinator'], $this->partnersOf($led));
        $this->assertSame([self::KEPT_PARTNER => 'partner'], $this->partnersOf($onlyKept));
        $deleted = $this->row("SELECT * FROM `partner` WHERE `id` = $duplicate");
        $this->assertSame([$this->clock->now()->format('Y-m-d H:i:s'), self::ADMIN], [$deleted['deleted_at'], $deleted['deleted_by']]);

        $audit = $this->auditAfter($before);
        $this->assertSame(
            [['update', 'project_partner', $onlyDuplicate], ['delete', 'project_partner', $both], ['delete', 'project_partner', $led], ['update', 'project_partner', $led], ['soft_delete', 'partner', $duplicate], ['merge', 'partner', self::KEPT_PARTNER]],
            array_map(fn(array $r) => [$r['action'], $r['entity_type'], $r['entity_id']], $audit),
        );
        $this->assertSame([['partner_id' => $duplicate], ['partner_id' => self::KEPT_PARTNER]], [$audit[0]['old_values'], $audit[0]['new_values']]);
        $this->assertSame(['partner_id' => $duplicate, 'role' => 'partner'], $audit[1]['old_values']);
    }

    public function test_the_statistics_and_the_search_only_know_the_partner_kept(): void
    {
        $duplicate = $this->insertPartner();
        foreach ([$duplicate, self::KEPT_PARTNER] as $partner) {
            $this->insert('project_partner', ['project_id' => $this->insertProject(), 'partner_id' => $partner, 'role' => 'partner']);
        }
        $figures = ['controller' => 'partner', 'action' => 'figures'];
        $this->actAsAdmin();
        $this->assertSame(2, json_decode($this->get($figures)->body, true)['partners']);

        $this->merge('partner', self::KEPT_PARTNER, $duplicate);

        $this->assertSame(1, json_decode($this->get($figures)->body, true)['partners']);
        $this->assertStatus(404, $this->get(['controller' => 'partner', 'action' => 'show', 'id' => (string) $duplicate]));
        $this->actingAs(2, 'user', 'holder', 1);
        $found = json_decode($this->get(['controller' => 'partner', 'action' => 'search', 'q' => 'lund'])->body, true);
        $this->assertSame([self::KEPT_PARTNER], array_column($found, 'id'));
    }

    public function test_a_holder_who_types_the_name_of_a_merged_partner_is_offered_the_one_kept(): void
    {
        $first = $this->insertPartner();
        $second = $this->insertPartner(['name' => 'Lund', 'normalized_name' => 'lunds hogskola']);
        $this->actAsAdmin();
        // Merged twice: the first duplicate went to one that became a duplicate itself.
        $this->assertStatus(302, $this->merge('partner', $second, $first));
        $this->assertStatus(302, $this->merge('partner', self::KEPT_PARTNER, $second));
        $project = $this->insertProject(['scope' => 'international']);
        $this->actingAs(2, 'user', 'holder', 1);

        $response = $this->post(['controller' => 'project', 'action' => 'partner_create', 'id' => (string) $project], [
            'name' => 'Lunds Universitet', 'country_create' => '18', 'city' => 'Lund', 'type' => 'university', 'website' => '', 'new_role' => 'partner',
        ]);

        $this->assertStatus(422, $response);
        $this->assertSee('existe déjà', $response);
        $this->assertSee('name="partner_id" value="' . self::KEPT_PARTNER . '"', $response);
        $this->assertDontSee('retiré de la plateforme', $response);
    }

    // ---------------------------------------------------------------
    // The page
    // ---------------------------------------------------------------

    public function test_the_page_offers_the_records_with_their_number_of_projects(): void
    {
        $duplicate = $this->insertCall();
        $this->insertProject(['program_id' => 4, 'call_id' => $duplicate]);
        $this->actAsAdmin();

        $page = $this->get($this->route('call', ['duplicate' => (string) $duplicate]));

        $this->assertStatus(200, $page);
        $this->assertTrue(preg_match('#<option value="' . $duplicate . '" selected>[^<]*PRFU 2027 \(saisi deux fois\)[^<]*1 projet#', $page->body) === 1, 'Le doublon est déjà choisi.');
        $this->assertSee('data-confirm=', $page);
        $this->assertSee('Lund University', $this->get($this->route('partner')));
        // The list of calls and the page of a partner lead here.
        $this->assertSee('controller=merge&amp;action=index&amp;kind=call&amp;duplicate=5', $this->get(['controller' => 'reference', 'action' => 'index', 'table' => 'call']));
        $this->assertSee('controller=merge&amp;action=index&amp;kind=partner&amp;duplicate=7', $this->get(['controller' => 'partner', 'action' => 'show', 'id' => '7']));
        $this->actingAs(4, 'ministry', 'ministry');
        $this->assertDontSee('controller=merge', $this->get(['controller' => 'partner', 'action' => 'show', 'id' => '7']));
    }

    public function test_a_merge_needs_two_different_existing_records(): void
    {
        $this->actAsAdmin();
        $before = $this->lastAuditId();
        // Call 11 is logically deleted.
        foreach (['call' => [[5, 5], [5, 11], [11, 5], [5, 999], ['', 5], [5, 'x']], 'partner' => [[7, 7], [7, 999], ['', 7]]] as $kind => $choices) {
            foreach ($choices as [$keep, $duplicate]) {
                $this->assertStatus(422, $this->merge($kind, $keep, $duplicate));
            }
        }
        $this->assertStatus(404, $this->get($this->route('region')));
        $this->assertStatus(404, $this->merge('region', 1, 2));
        $this->assertSame([], $this->auditAfter($before));
    }

    public function test_only_the_admin_roles_merge(): void
    {
        foreach ([[2, 'user', 'holder', 1], [3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null]] as [$id, $username, $role, $institution]) {
            $this->actingAs($id, $username, $role, $institution);
            $this->assertStatus(403, $this->get($this->route('call')));
            $this->assertStatus(403, $this->merge('call', 5, 9));
        }
        $this->actAsAdmin();
        $this->assertStatus(403, $this->post($this->route('call'), ['keep' => '5', 'duplicate' => '9', 'csrf_token' => 'faux']));
        $this->assertSame(null, $this->row('SELECT `deleted_at` FROM `call` WHERE `id` = 9')['deleted_at']);
    }
}
