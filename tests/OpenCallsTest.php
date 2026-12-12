<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/**
 * The public "Open calls" page. Each test adds its own program and calls,
 * so it does not depend on which calls the seed happens to hold.
 */
final class OpenCallsTest extends TestCase
{
    private const PAGE = ['controller' => 'call', 'action' => 'open'];

    public function test_anonymous_visitor_opens_the_page_from_the_menu(): void
    {
        $this->assertSee('href="index.php?controller=call&amp;action=open"', $this->get());

        $response = $this->get(self::PAGE);

        $this->assertStatus(200, $response);
        $this->assertSee('Appels ouverts', $response);
    }

    public function test_call_is_listed_on_its_deadline_day_and_gone_the_day_after(): void
    {
        $program = $this->addProgram('Programme Test Échéance');
        $this->addCall($program, 'Appel Test Échéance', '2027-03-15');

        $this->clock->set('2027-03-15 23:59:00');
        $response = $this->get(self::PAGE);
        $this->assertSee('Appel Test Échéance', $response);
        $this->assertSee('Programme Test Échéance', $response);
        $this->assertSee('15/03/2027', $response);

        $this->clock->set('2027-03-16 00:00:00');
        $this->assertDontSee('Appel Test Échéance', $this->get(self::PAGE));
    }

    public function test_call_without_deadline_is_always_listed(): void
    {
        $program = $this->addProgram('Programme Test Continu');
        $this->addCall($program, 'Appel Test Continu', null);

        $this->clock->set('2045-06-01 12:00:00');
        $response = $this->get(self::PAGE);

        $this->assertSee('Appel Test Continu', $response);
        $this->assertSee('Sans date limite', $response);
    }

    public function test_logically_deleted_call_is_never_listed(): void
    {
        $program = $this->addProgram('Programme Test Supprimé');
        $this->addCall($program, 'Appel Test Supprimé', '2027-03-15', deleted: true);

        $this->clock->set('2027-01-10 09:00:00');

        $this->assertDontSee('Appel Test Supprimé', $this->get(self::PAGE));
    }

    public function test_call_of_a_logically_deleted_program_is_not_listed(): void
    {
        $program = $this->addProgram('Programme Test Retiré', deleted: true);
        $this->addCall($program, 'Appel Test Programme Retiré', '2027-03-15');

        $this->clock->set('2027-01-10 09:00:00');

        $this->assertDontSee('Appel Test Programme Retiré', $this->get(self::PAGE));
    }

    public function test_calls_are_sorted_by_nearest_deadline_with_no_deadline_last(): void
    {
        $program = $this->addProgram('Programme Test Tri');
        // Inserted out of order on purpose.
        $this->addCall($program, 'Appel Tri Sans Date', null);
        $this->addCall($program, 'Appel Tri Lointain', '2027-09-30');
        $this->addCall($program, 'Appel Tri Proche', '2027-02-01');

        $this->clock->set('2027-01-10 09:00:00');
        $body = $this->get(self::PAGE)->body;

        $near = strpos($body, 'Appel Tri Proche');
        $far = strpos($body, 'Appel Tri Lointain');
        $none = strpos($body, 'Appel Tri Sans Date');
        $this->assertTrue($near !== false && $far !== false && $none !== false, 'Les trois appels doivent être listés.');
        $this->assertTrue($near < $far, 'L\'échéance la plus proche doit venir en premier.');
        $this->assertTrue($far < $none, 'Un appel sans date limite doit venir après les appels datés.');
    }

    public function test_intro_text_comes_from_the_settings(): void
    {
        $this->db->exec("UPDATE `setting` SET `value` = 'Texte d''introduction modifié' WHERE `key` = 'open_calls_intro'");

        $this->assertSee('Texte d&#039;introduction modifié', $this->get(self::PAGE));
    }

    public function test_page_says_so_when_no_call_is_open(): void
    {
        $this->db->exec('UPDATE `call` SET `deadline` = \'2020-01-01\'');
        $this->clock->set('2027-01-10 09:00:00');

        $response = $this->get(self::PAGE);

        $this->assertSee('Aucun appel ouvert pour le moment.', $response);
        $this->assertDontSee('<table', $response);
    }

    public function test_titles_are_escaped(): void
    {
        $program = $this->addProgram('Programme <b>gras</b>');
        $this->addCall($program, 'Appel <script>x</script>', null);

        $response = $this->get(self::PAGE);

        $this->assertSee('Appel &lt;script&gt;x&lt;/script&gt;', $response);
        $this->assertDontSee('<script>x</script>', $response);
        $this->assertDontSee('<b>gras</b>', $response);
    }

    // ---------------------------------------------------------------

    private function addProgram(string $name, bool $deleted = false): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `funding_program` (`name`, `acronym`, `funder`, `budget_mode`, `deleted_at`)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, 'TEST', 'Bailleur de test', 'estimate', $deleted ? '2026-11-01 10:00:00' : null]);
        return (int) $this->db->lastInsertId();
    }

    private function addCall(int $programId, string $title, ?string $deadline, bool $deleted = false): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO `call` (`program_id`, `title`, `year`, `deadline`, `deleted_at`)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$programId, $title, 2027, $deadline, $deleted ? '2026-11-01 10:00:00' : null]);
    }

    public function test_calls_are_shown_as_cards_with_their_badge(): void
    {
        $this->clock->set('2026-12-12 10:00:00');

        $response = $this->get(self::PAGE);

        $this->assertSee('class="card call-card', $response);
        $this->assertSee('Dans 68 jours', $response);
        $this->assertDontSee('<table', $response);
    }
}
