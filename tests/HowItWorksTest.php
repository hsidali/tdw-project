<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The public "how it works" page: which of an intention or a project to declare, and what happens next. */
final class HowItWorksTest extends TestCase
{
    private const PAGE = ['controller' => 'home', 'action' => 'how'];
    private const LINK = 'href="index.php?controller=home&amp;action=how"';

    public function test_a_visitor_reads_what_an_intention_and_a_project_are(): void
    {
        $response = $this->get(self::PAGE);

        $this->assertStatus(200, $response);
        $this->assertSee('<h1>Comment ça marche</h1>', $response);
        $this->assertSee('Une intention', $response);
        $this->assertSee('J&#039;ai une idée', $response);
        $this->assertSee('Un projet', $response);
        $this->assertSee('Je prépare un dossier', $response);
    }

    public function test_the_page_explains_the_declarations_in_the_order_of_the_states(): void
    {
        $response = $this->get(self::PAGE);

        $this->assertSee("la date à laquelle l'étape a réellement eu lieu", $response);
        preg_match_all('#<h3 class="h5">([^<]+)</h3>#', $response->body, $states);
        $this->assertSame(['Brouillon', 'En préparation', 'Soumis', 'En évaluation', 'Accepté ou refusé'], $states[1]);
        $this->assertSee('en dehors de la plateforme', $response);
    }

    /** A project created as "submitted" is submitted today, and any submission needs a program. */
    public function test_the_page_says_how_to_record_an_application_already_sent(): void
    {
        $response = $this->get(self::PAGE);

        $this->assertSee('créez le projet en brouillon, puis déclarez la soumission avec sa vraie date', $response);
        $this->assertSee('Il faut avoir choisi un programme de financement.', $response);
    }

    public function test_the_page_explains_the_help_requests_and_lists_what_one_can_ask_for(): void
    {
        $response = $this->get(self::PAGE);

        $this->assertSee("Demander de l'aide", $response);
        foreach (['Trouver des partenaires', 'Rédiger la candidature', 'Établir le budget', 'Trouver un appel'] as $need) {
            $this->assertSee("<li>$need</li>", $response);
        }
        $this->assertSee('Le gestionnaire de votre établissement', $response);
    }

    public function test_the_page_says_who_reads_the_declarations(): void
    {
        $this->assertSee('Vos intentions et vos projets ne sont jamais publics.', $this->get(self::PAGE));
    }

    public function test_the_menu_the_home_page_and_the_footer_lead_to_the_page(): void
    {
        $home = $this->get()->body;
        foreach (['menu' => ['<header', '</header>'], 'accueil' => ['id="how-title"', '</section>'], 'pied de page' => ['<footer', '</footer>']] as $place => [$from, $to]) {
            $part = strstr((string) strstr($home, $from), $to, true);
            $this->assertTrue(is_string($part) && str_contains($part, self::LINK), "Lien absent : $place.");
        }

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertSee(self::LINK . ' aria-current="page"', $this->get(self::PAGE));
    }

    public function test_only_visitors_are_invited_to_sign_up_at_the_end(): void
    {
        $this->assertSee('id="invite-title"', $this->get(self::PAGE));

        $this->actingAs(2, 'user', 'holder', 1);
        $this->assertDontSee('id="invite-title"', $this->get(self::PAGE));
    }
}
