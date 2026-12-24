<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Response;
use Tests\Support\TestCase;

/** The superadmin reads the audit log: who did what, on which record, with the values before and after. */
final class AuditLogTest extends TestCase
{
    private const PAGE = ['controller' => 'audit', 'action' => 'index'];

    /** Reads the log as the superadmin (seeded account 5). */
    private function log(array $filters = [], string $action = 'results'): Response
    {
        $this->actingAs(5, 'devteam', 'superadmin');
        return $this->get(['controller' => 'audit', 'action' => $action] + $filters);
    }

    private function entry(array $values): void
    {
        $values += ['account_id' => 2, 'account_role' => 'holder', 'action' => 'update', 'entity_type' => 'project', 'entity_id' => 1, 'ip' => '10.0.0.1', 'created_at' => '2026-11-10 10:00:00'];
        $this->db->prepare(
            'INSERT INTO `audit_log` (`' . implode('`, `', array_keys($values)) . '`) VALUES (' . implode(', ', array_fill(0, count($values), '?')) . ')'
        )->execute(array_values($values));
    }

    /** The IP addresses shown, in order: each test gives its entries their own. */
    private function shown(array $filters): array
    {
        preg_match_all('/\b10\.0\.0\.\d+\b/', $this->log($filters)->body, $found);
        return $found[0];
    }

    public function test_an_entry_says_who_what_on_which_record_when_and_from_where(): void
    {
        $this->entry(['action' => 'status_change', 'entity_id' => 42, 'ip' => '10.0.0.7', 'created_at' => '2026-11-10 14:05:09',
            'old_values' => '{"status":"submitted"}', 'new_values' => '{"status":"refused","causes":[3,4],"comment":null}']);

        $page = $this->log([], 'index');

        $this->assertStatus(200, $page);
        foreach (['Amine Benali', 'Porteur', 'Changement d&#039;état', 'Projet nº 42', '10/11/2026 14:05:09', '10.0.0.7'] as $text) {
            $this->assertSee($text, $page);
        }
    }

    public function test_the_old_and_new_values_are_side_by_side_line_by_line(): void
    {
        $this->entry(['old_values' => '{"status":"submitted","title":"<b>Ancien</b>"}', 'new_values' => '{"status":"refused","causes":[3,4],"title":null}']);

        $page = $this->log(['type' => 'project']);

        preg_match_all('#<tr><th scope="row">(.*?)</th><td>(.*?)</td><td>(.*?)</td></tr>#s', $page->body, $lines, PREG_SET_ORDER);
        $this->assertSame([
            ['status', 'submitted', 'refused'],
            ['title', '&lt;b&gt;Ancien&lt;/b&gt;', '(vide)'],
            ['causes', '—', '[3,4]'],
        ], array_map(fn(array $line) => array_slice($line, 1), $lines));
    }

    public function test_the_latest_entry_comes_first(): void
    {
        $this->entry(['ip' => '10.0.0.1']);
        $this->entry(['ip' => '10.0.0.2']);

        $this->assertSame(['10.0.0.2', '10.0.0.1'], $this->shown([]));
    }

    public function test_each_filter_keeps_only_its_entries(): void
    {
        $this->entry(['ip' => '10.0.0.1']);
        $this->entry(['ip' => '10.0.0.2', 'account_id' => 3, 'account_role' => 'manager']);
        $this->entry(['ip' => '10.0.0.3', 'action' => 'archive']);
        $this->entry(['ip' => '10.0.0.4', 'entity_type' => 'intention']);
        $this->entry(['ip' => '10.0.0.5', 'entity_id' => 77]);
        $this->entry(['ip' => '10.0.0.6', 'created_at' => '2026-11-12 00:00:00']);
        $this->entry(['ip' => '10.0.0.7', 'created_at' => '2026-11-14 23:59:59']);
        $this->entry(['ip' => '10.0.0.8', 'account_id' => null, 'account_role' => null, 'action' => 'login_failed', 'entity_type' => 'account', 'entity_id' => null]);

        $this->assertSame(['10.0.0.2'], $this->shown(['q' => 'manager']), 'Nom d\'utilisateur :');
        $this->assertSame(6, count($this->shown(['q' => 'BENALI'])), 'Nom complet, sans la casse :');
        $this->assertSame(['10.0.0.3'], $this->shown(['event' => 'archive']), 'Action :');
        $this->assertSame(['10.0.0.4'], $this->shown(['type' => 'intention']), 'Type :');
        $this->assertSame(['10.0.0.5'], $this->shown(['type' => 'project', 'record' => '77']), 'Numéro :');
        $this->assertSame(['10.0.0.7', '10.0.0.6'], $this->shown(['from' => '2026-11-12', 'to' => '2026-11-14']), 'Les deux jours compris :');
        $this->assertSame(['10.0.0.6'], $this->shown(['from' => '2026-11-11', 'to' => '2026-11-13']), 'Période :');
        $this->assertSame(['10.0.0.8'], $this->shown(['event' => 'login_failed']), 'Sans compte :');
        $this->assertSame([], $this->shown(['q' => 'manager', 'event' => 'archive']), 'Ensemble :');
    }

    public function test_a_meaningless_filter_is_no_filter_and_what_was_asked_stays_in_the_form(): void
    {
        $this->entry(['ip' => '10.0.0.1']);
        $this->assertSame(['10.0.0.1'], $this->shown(['event' => 'inconnue', 'type' => 'x', 'record' => 'abc', 'from' => '2026-02-31']));

        $page = $this->log(['q' => 'ben"ali', 'event' => 'archive', 'record' => '12', 'from' => '2026-11-01'], 'index');
        foreach (['value="ben&quot;ali"', '<option value="archive" selected>', 'value="12"', 'value="2026-11-01"'] as $kept) {
            $this->assertSee($kept, $page);
        }
    }

    public function test_the_log_is_paginated_and_the_links_keep_the_filters(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->entry(['ip' => "10.0.0.$i", 'action' => 'archive']);
        }
        $first = $this->shown(['event' => 'archive']);
        $this->assertSame([25, '10.0.0.30'], [count($first), $first[0]]);
        $this->assertSame(['10.0.0.5', '10.0.0.4', '10.0.0.3', '10.0.0.2', '10.0.0.1'], $this->shown(['event' => 'archive', 'page' => '2']));
        $this->assertSee('controller=audit&amp;action=index&amp;event=archive&amp;page=2', $this->log(['event' => 'archive']));
    }

    public function test_a_long_log_does_not_list_every_page(): void
    {
        for ($i = 0; $i < 25 * 30; $i++) {
            $this->entry(['action' => 'archive']);
        }
        preg_match_all('#class="page-link"[^>]*>([^<]+)<#', $this->log(['event' => 'archive', 'page' => '15'])->body, $links);
        $this->assertSame(['Précédent', '1', '…', '13', '14', '15', '16', '17', '…', '30', 'Suivant'], $links[1]);
    }

    public function test_reading_the_log_writes_nothing_in_it(): void
    {
        $count = fn(): int => (int) $this->db->query('SELECT COUNT(*) FROM `audit_log`')->fetchColumn();
        $before = $count();
        $this->log([], 'index');
        $this->log();
        $this->assertSame($before, $count());
    }
}
