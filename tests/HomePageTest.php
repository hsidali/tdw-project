<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class HomePageTest extends TestCase
{
    public function test_root_url_shows_the_home_page_inside_the_layout(): void
    {
        $response = $this->get();

        $this->assertStatus(200, $response);
        // Layout: header with the site name from the database, menu, footer.
        $this->assertSee('<header', $response);
        $this->assertSee('Plateforme nationale de suivi des projets', $response);
        $this->assertSee('<nav', $response);
        $this->assertSee('<footer', $response);
        // Home content: the introduction text from the database.
        $this->assertSee('Les porteurs déclarent l&#039;avancement de leurs projets', $response);
    }

    public function test_footer_year_comes_from_the_clock(): void
    {
        $this->clock->set('2031-03-15 09:00:00');

        $this->assertSee('© 2031', $this->get());
    }

    public function test_the_next_open_calls_are_shown_as_cards_with_their_program(): void
    {
        $this->clock->set('2026-12-12 10:00:00');

        $response = $this->get();

        $this->assertSee('class="card call-card', $response);
        $this->assertSee('Erasmus+ KA171 : appel 2027', $response);
        $this->assertSee('Date limite : 25/02/2027', $response);
        $this->assertSee('Commission européenne', $response);
        $this->assertSee('KA171', $response);
        $this->assertDontSee('Erasmus+ KA171 : appel 2026', $response); // closed
    }

    public function test_the_home_page_shows_six_cards_at_most_but_counts_every_open_call(): void
    {
        $this->clock->set('2026-12-12 10:00:00');
        $this->db->exec("INSERT INTO `call` (`program_id`, `title`, `year`, `deadline`) VALUES
            (1, 'Appel extra 1', 2027, '2027-06-01'), (1, 'Appel extra 2', 2027, '2027-06-02'), (1, 'Appel extra 3', 2027, '2027-06-03')");

        $response = $this->get();

        $this->assertSame(6, substr_count($response->body, 'class="card call-card'), 'Nombre de cartes.');
        $this->assertSee('<strong>9</strong> appels ouverts', $response);
    }

    public function test_the_badge_warns_when_the_deadline_is_close(): void
    {
        $this->clock->set('2027-02-24 10:00:00');
        $this->assertSee('Demain', $this->get());

        $this->clock->set('2027-02-25 10:00:00');
        $this->assertSee('Dernier jour', $this->get());

        $this->clock->set('2027-02-11 10:00:00');
        $this->assertSee('Dans 14 jours', $this->get());
    }

    public function test_a_call_without_a_deadline_is_always_open(): void
    {
        $this->clock->set('2026-12-12 10:00:00');

        $this->assertSee('Toujours ouvert', $this->get());
    }

    public function test_the_page_says_so_when_no_call_is_open(): void
    {
        $this->clock->set('2031-01-01 10:00:00');
        $this->db->exec('UPDATE `call` SET `deadline` = \'2030-01-01\' WHERE `deadline` IS NULL');

        $response = $this->get();

        $this->assertSee('Aucun appel ouvert pour le moment.', $response);
        $this->assertDontSee('call-card', $response);
    }

    public function test_a_visitor_is_offered_the_sign_up_and_a_logged_in_account_is_not(): void
    {
        $signup = 'controller=auth&amp;action=signup';
        $this->assertSee($signup, $this->get());

        $this->actingAs(2, 'user', 'holder', 1);
        $page = $this->get();
        $this->assertTrue(substr_count($page->body, $signup) === 0, 'Le lien d\'inscription ne doit pas apparaître.');
    }

    public function test_call_text_is_escaped_on_the_cards(): void
    {
        $this->clock->set('2026-12-12 10:00:00');
        $this->db->exec("UPDATE `call` SET `title` = '<script>x</script>', `description` = '<b>gras</b>' WHERE `id` = 1");

        $response = $this->get();

        $this->assertSee('&lt;script&gt;x&lt;/script&gt;', $response);
        $this->assertDontSee('<script>x</script>', $response);
        $this->assertDontSee('<b>gras</b>', $response);
    }

    public function test_the_footer_links_follow_the_login_state(): void
    {
        $visitor = $this->get();
        $this->assertSee('controller=auth&amp;action=login', $visitor);
        $this->assertDontSee('controller=profile', $visitor);

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertSee('footer-links"', $this->get());
        $this->assertSee('controller=profile&amp;action=edit', $this->get());
    }

    public function test_the_page_links_its_favicon(): void
    {
        $this->assertSee('href="assets/img/favicon.svg"', $this->get());
        $this->assertTrue(is_file(__DIR__ . '/../assets/img/favicon.svg'), 'Le fichier favicon.svg est absent.');
    }
}
