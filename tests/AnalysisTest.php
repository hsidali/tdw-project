<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/**
 * The failure and help-need analysis: its JSON addresses and its two lists,
 * checked against cases inserted at known dates (see insertCases). Seeded
 * causes: 1 Éligibilité, 2 Manque de partenaires, 3 Délais, 4 Budget,
 * 5 Qualité scientifique, 6 Critères d'évaluation, 7 Autre.
 */
final class AnalysisTest extends TestCase
{
    private const PAGE = ['controller' => 'analysis', 'action' => 'index'];
    private const CAUSES = ['controller' => 'analysis', 'action' => 'causes'];
    private const COMPARISONS = ['controller' => 'analysis', 'action' => 'comparisons'];
    private const NEEDS = ['controller' => 'analysis', 'action' => 'needs'];
    private const HELP = ['controller' => 'analysis', 'action' => 'help'];
    private const HELP_RESULTS = ['controller' => 'analysis', 'action' => 'help_results'];
    private const FEEDBACK = ['controller' => 'analysis', 'action' => 'feedback'];
    private const FEEDBACK_RESULTS = ['controller' => 'analysis', 'action' => 'feedback_results'];

    // ---------------------------------------------------------------
    // Who sees what
    // ---------------------------------------------------------------

    public function test_the_ministry_and_admin_roles_and_the_managers_open_the_analysis_nobody_else(): void
    {
        $routes = [self::PAGE, self::CAUSES, self::COMPARISONS, self::NEEDS, self::FEEDBACK, self::FEEDBACK_RESULTS];
        foreach ($routes as $route) {
            $this->assertStatus(302, $this->get($route));
        }
        $this->actingAs(2, 'user', 'holder', 1);
        foreach ($routes as $route) {
            $this->assertStatus(403, $this->get($route));
        }
        $this->assertDontSee('controller=analysis', $this->get(['controller' => 'call', 'action' => 'open']));
        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin'], [3, 'manager', 'manager', 1]] as $account) {
            $this->actingAs(...$account);
            foreach ($routes as $route) {
                $this->assertStatus(200, $this->get($route));
            }
            $this->assertSee('href="index.php?controller=analysis&amp;action=index"', $this->get(['controller' => 'call', 'action' => 'open']));
        }
    }

    public function test_the_individual_help_requests_are_for_the_ministry_and_admin_roles_only(): void
    {
        foreach ([[2, 'user', 'holder', 1], [3, 'manager', 'manager', 1]] as $account) {
            $this->actingAs(...$account);
            $this->assertStatus(403, $this->get(self::HELP));
            $this->assertStatus(403, $this->get(self::HELP_RESULTS));
        }
        // The manager has a list of their own, so this one is not offered.
        $this->assertDontSee('action=help"', $this->get(self::PAGE));

        foreach ([[4, 'ministry', 'ministry'], [1, 'admin', 'admin'], [5, 'devteam', 'superadmin']] as $account) {
            $this->actingAs(...$account);
            $this->assertStatus(200, $this->get(self::HELP));
            $this->assertStatus(200, $this->get(self::HELP_RESULTS));
            $this->assertSee('action=help"', $this->get(self::PAGE));
        }
    }

    // ---------------------------------------------------------------
    // Rankings
    // ---------------------------------------------------------------

    public function test_causes_are_ranked_in_each_context(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $rankings = $this->json(self::CAUSES)['rankings'];
        $this->assertSame(['Budget' => 3, 'Délais' => 1, 'Manque de partenaires' => 1], $this->counts($rankings['abandonment']));
        $this->assertSame(['Délais' => 2, 'Autre' => 1], $this->counts($rankings['non_submission']));
        $this->assertSame(['Qualité scientifique' => 3, 'Budget' => 2, 'Éligibilité' => 1], $this->counts($rankings['refusal']));
    }

    public function test_the_primary_view_counts_each_case_once_by_its_primary_cause(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $rankings = $this->json(self::CAUSES + ['causes' => 'primary'])['rankings'];
        // Budget is named most often in abandonments, but is the primary cause of one only.
        $this->assertSame(['Budget' => 1, 'Délais' => 1, 'Manque de partenaires' => 1], $this->counts($rankings['abandonment']));
        $this->assertSame(['Délais' => 2], $this->counts($rankings['non_submission']));
        $this->assertSame(['Budget' => 2, 'Qualité scientifique' => 1], $this->counts($rankings['refusal']));
    }

    public function test_a_logically_deleted_cause_has_no_row_but_its_cases_still_count(): void
    {
        $this->insertCases();
        $this->db->exec("UPDATE `failure_cause` SET `deleted_at` = '2026-12-01 10:00:00' WHERE `id` = 5");
        $this->actingAs(4, 'ministry', 'ministry');

        $all = $this->json(self::CAUSES);
        $this->assertSame(['Budget' => 2, 'Éligibilité' => 1], $this->counts($all['rankings']['refusal']));
        $this->assertSame(3, $all['cases']['refusal']);
    }

    // ---------------------------------------------------------------
    // Cases, and the intentions archived without a reason
    // ---------------------------------------------------------------

    public function test_intentions_archived_without_a_reason_are_counted_apart_from_the_abandoned_ones(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        // One of the 3 abandoned intentions is archived too: it was explained, so it stays abandoned.
        $this->assertSame(
            ['abandonment' => 3, 'archived_without_reason' => 2, 'non_submission' => 2, 'refusal' => 3],
            $this->json(self::CAUSES)['cases'],
        );
    }

    // ---------------------------------------------------------------
    // Filters and scope
    // ---------------------------------------------------------------

    public function test_the_period_applies_to_the_day_of_the_abandonment_the_archiving_or_the_decision(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $in = fn(string $from, string $to): array => $this->json(self::CAUSES + ['from' => $from, 'to' => $to])['cases'];
        $this->assertSame(['abandonment' => 2, 'archived_without_reason' => 1, 'non_submission' => 1, 'refusal' => 1], $in('2025-01-01', '2025-12-31'));
        $this->assertSame(['abandonment' => 1, 'archived_without_reason' => 1, 'non_submission' => 1, 'refusal' => 2], $in('2026-01-01', '2026-12-31'));
        // Both ends are included, whatever the time of day.
        $this->assertSame(1, $in('2025-05-10', '2025-05-10')['abandonment']);
        // A date that means nothing is no limit.
        $this->assertSame(3, $in('hier', '2026-02-30')['abandonment']);
    }

    public function test_causes_are_filtered_by_program_institution_and_region_alone_and_combined(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $cases = fn(array $filters): array => array_values($this->json(self::CAUSES + $filters)['cases']);
        $this->assertSame([1, 0, 1, 2], $cases(['program' => '3']));
        $this->assertSame([2, 1, 1, 1], $cases(['institution' => '1']));
        $this->assertSame([1, 1, 0, 1], $cases(['region' => '2']));
        $this->assertSame([1, 0, 1, 1], $cases(['program' => '3', 'institution' => '1']));
        $this->assertSame([0, 0, 0, 0], $cases(['institution' => '1', 'region' => '2']));
        $this->assertSame(
            ['Budget' => 1, 'Qualité scientifique' => 1],
            $this->counts($this->json(self::CAUSES + ['region' => '2'])['rankings']['refusal']),
        );
    }

    public function test_a_manager_only_gets_their_institution_whatever_the_request_says(): void
    {
        $this->insertCases();
        $this->insertHelp();
        $this->insertFeedback();
        $this->actingAs(3, 'manager', 'manager', 1);

        foreach ([[], ['institution' => '7'], ['region' => '2']] as $asked) {
            // The project that got the ESI feedback is a second refusal.
            $this->assertSame([2, 1, 1, 2], array_values($this->json(self::CAUSES + $asked)['cases']));
            $this->assertSame(['ESI'], array_column($this->json(self::COMPARISONS + $asked)['institutions']['all'], 'label'));
            $this->assertSame(3, array_sum(array_column($this->json(self::NEEDS + $asked)['needs'], 'total')));
            $feedback = $this->get(self::FEEDBACK_RESULTS + $asked);
            $this->assertSee('Budget peu détaillé', $feedback);
            $this->assertDontSee('Consortium trop réduit', $feedback);
        }
        $page = $this->get(self::PAGE);
        $this->assertDontSee('name="institution"', $page);
        $this->assertDontSee('name="region"', $page);
    }

    public function test_the_page_keeps_the_filters_of_its_address(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $page = $this->get(self::PAGE + ['program' => '3', 'from' => '2026-01-01', 'causes' => 'primary']);

        $this->assertSee('<option value="3" selected>PHC Tassili</option>', $page);
        $this->assertSee('value="2026-01-01"', $page);
        $this->assertSee('<option value="primary" selected>', $page);
        // Going to a list keeps them too.
        $this->assertSee('controller=analysis&amp;action=feedback&amp;program=3&amp;from=2026-01-01', $page);
    }

    public function test_a_list_keeps_the_primary_causes_choice_of_the_charts(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        // The lists do not use it, but filtering one must not lose it on the way back.
        $this->assertSee('<input type="hidden" name="causes" value="primary">', $this->get(self::FEEDBACK + ['causes' => 'primary']));
        $this->assertDontSee('name="causes"', $this->get(self::FEEDBACK));
    }

    // ---------------------------------------------------------------
    // Comparisons
    // ---------------------------------------------------------------

    public function test_causes_are_compared_by_program_with_work_without_a_program_last(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $programs = $this->json(self::COMPARISONS)['programs'];
        $this->assertSame([
            'PHC Tassili' => [1 => 1, 3 => 1, 4 => 2, 5 => 2, 7 => 1],
            'KA171' => [2 => 1, 4 => 2, 5 => 1],
            'Sans programme' => [3 => 2, 4 => 1],
        ], $this->compared($programs['all']));
        $this->assertSame(['PHC Tassili' => [1 => 1, 4 => 1, 5 => 2], 'KA171' => [4 => 1, 5 => 1]], $this->compared($programs['refusal']));
    }

    public function test_causes_are_compared_by_institution_in_one_context_and_by_primary_cause(): void
    {
        $this->insertCases();
        $this->actingAs(4, 'ministry', 'ministry');

        $institutions = $this->json(self::COMPARISONS)['institutions'];
        $this->assertSame(['ESI' => [2 => 1, 4 => 2], 'UFMC1' => [3 => 1, 4 => 1]], $this->compared($institutions['abandonment']));

        $primary = $this->json(self::COMPARISONS + ['causes' => 'primary'])['institutions'];
        $this->assertSame(['ESI' => [5 => 1], 'UFMC1' => [4 => 1], 'USTHB' => [4 => 1]], $this->compared($primary['refusal']));
        $this->assertSame(['ESI' => 4, 'UFMC1' => 2, 'USTHB' => 2], array_column($primary['all'], 'total', 'label'));
    }

    // ---------------------------------------------------------------
    // Help needs
    // ---------------------------------------------------------------

    public function test_help_needs_are_counted_by_kind_and_status(): void
    {
        $this->insertHelp();
        $this->actingAs(4, 'ministry', 'ministry');

        $this->assertSame([
            ['label' => 'Établir le budget', 'open' => 2, 'contacted' => 0, 'closed' => 1, 'total' => 3],
            ['label' => 'Trouver des partenaires', 'open' => 0, 'contacted' => 1, 'closed' => 0, 'total' => 1],
        ], $this->json(self::NEEDS)['needs']);
    }

    public function test_help_needs_follow_the_same_filters(): void
    {
        $this->insertHelp();
        $this->actingAs(4, 'ministry', 'ministry');

        $total = fn(array $filters): int => array_sum(array_column($this->json(self::NEEDS + $filters)['needs'], 'total'));
        // The program is the one of the intention or of the project the request is about.
        $this->assertSame(2, $total(['program' => '3']));
        $this->assertSame(3, $total(['institution' => '1']));
        $this->assertSame(1, $total(['region' => '2']));
        $this->assertSame(1, $total(['from' => '2025-01-01', 'to' => '2025-12-31']));
    }

    public function test_the_ministry_reads_the_individual_requests_without_any_action(): void
    {
        $this->insertHelp();
        $this->actingAs(4, 'ministry', 'ministry');

        $page = $this->get(self::HELP);
        foreach (['Projet Sahara', 'Établir le budget', 'Chiffrer les missions', 'Clôturée', 'Aidé par la cellule Europe', 'ESI', 'UFMC1', 'Trouver des partenaires', 'Contactée'] as $text) {
            $this->assertSee($text, $page);
        }
        $this->assertDontSee('action=update', $page);
        $this->assertDontSee('Marquer contactée', $page);
        $this->assertDontSee('name="note"', $page);
        // Reading is all they can do: the manager's address refuses them.
        $id = (string) $this->db->query("SELECT MIN(`id`) FROM `help_request` WHERE `status` = 'open'")->fetchColumn();
        $this->assertStatus(403, $this->post(['controller' => 'help', 'action' => 'update', 'id' => $id], ['status' => 'closed']));
    }

    public function test_the_individual_requests_follow_the_filters_and_are_paginated(): void
    {
        $this->insertHelp();
        $this->actingAs(4, 'ministry', 'ministry');

        $est = $this->get(self::HELP_RESULTS + ['region' => '2']);
        $this->assertSee('1 demande', $est);
        $this->assertSee('Partenaire italien', $est);
        $this->assertDontSee('Chiffrer les missions', $est);
        $this->assertDontSee('<!DOCTYPE', $est);
        $this->assertSee('Aucune demande', $this->get(self::HELP_RESULTS + ['program' => '6']));

        $intention = $this->insertIntention([]);
        for ($i = 0; $i < 10; $i++) {
            $this->insertRequest(['intention_id' => $intention, 'message' => "Rang $i"]);
        }
        $second = $this->get(self::HELP_RESULTS + ['page' => '2', 'from' => '2024-01-01']);
        $this->assertSee('14 demandes', $second);
        $this->assertSee('action=help&amp;from=2024-01-01&amp;page=1', $second);
        $this->assertSame(4, substr_count($second->body, '<tr><td>'));
    }

    // ---------------------------------------------------------------
    // Evaluator feedback
    // ---------------------------------------------------------------

    public function test_evaluator_feedback_is_listed_with_its_project(): void
    {
        $ids = $this->insertFeedback();
        $this->actingAs(4, 'ministry', 'ministry');

        $page = $this->get(self::FEEDBACK);
        $this->assertSee('Commentaire', $page);
        $this->assertSee('Budget peu détaillé', $page);
        $this->assertSee('Recommandation', $page);
        $this->assertSee('Consortium trop réduit', $page);
        $this->assertSee('controller=project&amp;action=show&amp;id=' . $ids[0] . '">Projet Sahara</a>', $page);
        // The latest received comes first.
        $this->assertTrue(strpos($page->body, 'Consortium trop réduit') < strpos($page->body, 'Budget peu détaillé'), 'Le retour le plus récent n\'est pas le premier.');
    }

    public function test_evaluator_feedback_is_filtered_by_program_institution_region_and_period(): void
    {
        $this->insertFeedback();
        $this->actingAs(4, 'ministry', 'ministry');

        foreach ([['program' => '3'], ['institution' => '1'], ['region' => '1'], ['to' => '2026-03-01']] as $filter) {
            $results = $this->get(self::FEEDBACK_RESULTS + $filter);
            $this->assertSee('Budget peu détaillé', $results);
            $this->assertDontSee('Consortium trop réduit', $results);
        }
        $this->assertSee('Aucun retour', $this->get(self::FEEDBACK_RESULTS + ['program' => '3', 'institution' => '7']));
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    /**
     * Known cases, the primary cause written first:
     *   abandoned      ESI, KA171, 2025: Manque de partenaires, Budget (and archived in 2026);
     *                  ESI, PHC Tassili, 2026: Budget;
     *                  UFMC1, no program, 2025: Délais, Budget;
     *   no reason      ESI in 2025, UFMC1 in 2026;
     *   not submitted  ESI, PHC Tassili, 2025: Délais, Autre;
     *                  USTHB, no program, 2026: Délais;
     *   refused        ESI, PHC Tassili, 2025: Qualité scientifique, Éligibilité;
     *                  USTHB, PHC Tassili, 2026: Budget, Qualité scientifique;
     *                  UFMC1, KA171, 2026: Budget, Qualité scientifique.
     * And four that never count: an open intention, a converted one then archived, a draft nobody
     * archived, an accepted project then archived.
     */
    private function insertCases(): void
    {
        $abandoned = ['status' => 'abandoned'];
        $this->causes('intention', $this->insertIntention($abandoned + ['program_id' => 1, 'abandoned_at' => '2025-05-10 23:30:00', 'archived_at' => '2026-05-10 10:00:00']), [2, 4]);
        $this->causes('intention', $this->insertIntention($abandoned + ['program_id' => 3, 'abandoned_at' => '2026-02-01 10:00:00']), [4]);
        $this->causes('intention', $this->insertIntention($abandoned + ['institution_id' => 7, 'abandoned_at' => '2025-12-31 10:00:00']), [3, 4]);

        $this->insertIntention(['archived_at' => '2025-03-01 10:00:00']);
        $this->insertIntention(['institution_id' => 7, 'archived_at' => '2026-03-01 10:00:00']);
        $this->insertIntention([]);
        $this->insertIntention(['status' => 'converted', 'archived_at' => '2026-03-01 10:00:00']);

        $this->causes('non_submission', $this->insertProject(['program_id' => 3, 'archived_at' => '2025-06-01 10:00:00']), [3, 7]);
        $this->causes('non_submission', $this->insertProject(['institution_id' => 2, 'status' => 'preparation', 'archived_at' => '2026-06-01 10:00:00']), [3]);
        $this->insertProject([]);

        $refused = ['status' => 'refused', 'submitted_at' => '2025-01-15'];
        $this->causes('refusal', $this->insertProject($refused + ['program_id' => 3, 'decision_date' => '2025-09-01']), [5, 1]);
        $this->causes('refusal', $this->insertProject($refused + ['program_id' => 3, 'institution_id' => 2, 'decision_date' => '2026-01-01']), [4, 5]);
        $this->causes('refusal', $this->insertProject($refused + ['program_id' => 1, 'institution_id' => 7, 'decision_date' => '2026-12-31']), [4, 5]);
        $this->insertProject(['status' => 'accepted', 'submitted_at' => '2025-01-15', 'decision_date' => '2025-06-01', 'archived_at' => '2025-07-01 10:00:00']);
    }

    /** ESI: two budget requests on a PHC Tassili project (one closed), one on an intention; UFMC1: partners, in 2025. */
    private function insertHelp(): void
    {
        $project = $this->insertProject(['title' => 'Projet Sahara', 'program_id' => 3]);
        $intention = $this->insertIntention(['title' => 'Idée solaire']);
        $far = $this->insertIntention(['title' => 'Idée Est', 'institution_id' => 7]);
        $this->insertRequest(['project_id' => $project, 'message' => 'Chiffrer les missions', 'status' => 'closed', 'handler_note' => 'Aidé par la cellule Europe']);
        $this->insertRequest(['project_id' => $project, 'message' => 'Encore le budget']);
        $this->insertRequest(['intention_id' => $intention, 'message' => 'Combien demander']);
        $this->insertRequest(['intention_id' => $far, 'institution_id' => 7, 'help_need' => 'finding_partners', 'status' => 'contacted', 'message' => 'Partenaire italien', 'created_at' => '2025-06-01 10:00:00']);
    }

    /** @return int[] the two projects: ESI with PHC Tassili, UFMC1 with KA171 */
    private function insertFeedback(): array
    {
        $refused = ['status' => 'refused', 'submitted_at' => '2025-10-01', 'decision_date' => '2026-11-15'];
        $esi = $this->insertProject($refused + ['title' => 'Projet Sahara', 'program_id' => 3]);
        $far = $this->insertProject($refused + ['title' => 'Projet Rhumel', 'program_id' => 1, 'institution_id' => 7]);
        $row = ['recorded_by' => 2, 'recorded_at' => '2026-11-20 10:00:00'];
        $this->insert('evaluation_feedback', $row + ['project_id' => $esi, 'kind' => 'comment', 'body' => 'Budget peu détaillé', 'received_on' => '2026-03-01']);
        $this->insert('evaluation_feedback', $row + ['project_id' => $far, 'kind' => 'recommendation', 'body' => 'Consortium trop réduit', 'received_on' => '2026-11-15']);
        return [$esi, $far];
    }

    /** Records the causes of an intention, or of a project in a context; the first is the primary one. */
    private function causes(string $context, int $id, array $causes): void
    {
        foreach ($causes as $rank => $cause) {
            $row = ['cause_id' => $cause, 'is_primary' => $rank === 0 ? 1 : 0];
            $context === 'intention'
                ? $this->insert('intention_failure_cause', $row + ['intention_id' => $id])
                : $this->insert('project_failure_cause', $row + ['project_id' => $id, 'context' => $context]);
        }
    }

    private function insertIntention(array $over): int
    {
        return $this->insert('intention', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => 'Intention', 'idea' => 'Idée', 'created_at' => '2024-11-01 10:00:00',
        ]);
    }

    private function insertProject(array $over): int
    {
        return $this->insert('project', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'title' => 'Projet', 'scope' => 'national',
            'project_type_id' => 1, 'status' => 'draft', 'created_at' => '2024-11-01 10:00:00',
        ]);
    }

    private function insertRequest(array $over): int
    {
        return $this->insert('help_request', $over + [
            'holder_id' => 2, 'institution_id' => 1, 'help_need' => 'budget', 'message' => 'Aide', 'created_at' => '2026-11-02 10:00:00',
        ]);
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

    /** A ranking as label => count, in its order. */
    private function counts(array $ranking): array
    {
        return array_column($ranking, 'count', 'label');
    }

    /** A comparison as label => [cause id => count], causes by id; also checks each total. */
    private function compared(array $rows): array
    {
        $compared = [];
        foreach ($rows as $row) {
            ksort($row['causes']);
            $this->assertSame(array_sum($row['causes']), $row['total'], $row['label'] . ' :');
            $compared[$row['label']] = $row['causes'];
        }
        return $compared;
    }
}
