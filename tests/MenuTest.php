<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The layout's menu follows the logged-in account's role. */
final class MenuTest extends TestCase
{
    private const ADMIN_LINK = 'href="index.php?controller=admin&amp;action=index"';
    private const PROFILE_LINK = 'href="index.php?controller=profile&amp;action=edit"';

    public function test_a_visitor_sees_the_public_entries_and_the_login_link(): void
    {
        $response = $this->get();

        $this->assertSee('href="index.php?controller=auth&amp;action=login"', $response);
        $this->assertDontSee(self::PROFILE_LINK, $response);
        $this->assertDontSee(self::ADMIN_LINK, $response);
    }

    public function test_each_role_sees_its_name_and_only_the_entries_it_may_open(): void
    {
        $roles = [
            [2, 'user', 'holder', 'Porteur', false],
            [3, 'manager', 'manager', 'Gestionnaire', false],
            [4, 'ministry', 'ministry', 'Ministère', false],
            [1, 'admin', 'admin', 'Administrateur', true],
            [5, 'devteam', 'superadmin', 'Superadministrateur', true],
        ];
        foreach ($roles as [$id, $username, $role, $label, $seesAdmin]) {
            $this->actingAs($id, $username, $role);

            $response = $this->get(['controller' => 'call', 'action' => 'open']);

            $this->assertSee("$username · $label", $response);
            $this->assertSee(self::PROFILE_LINK, $response);
            $seesAdmin ? $this->assertSee(self::ADMIN_LINK, $response) : $this->assertDontSee(self::ADMIN_LINK, $response);
            $this->assertDontSee('href="index.php?controller=auth&amp;action=login"', $response);
        }
    }

    public function test_the_sidebar_groups_the_entries_and_leaves_out_the_groups_a_role_has_no_page_in(): void
    {
        $groups = [
            [3, 'manager', 'manager', 1, ['Général', 'Suivi', 'Analyse', 'Gestion']],
            [1, 'admin', 'admin', null, ['Général', 'Suivi', 'Analyse', 'Gestion']],
            [5, 'devteam', 'superadmin', null, ['Général', 'Suivi', 'Analyse', 'Gestion', 'Superadministration']],
        ];
        foreach ($groups as [$id, $username, $role, $institution, $expected]) {
            $this->actingAs($id, $username, $role, $institution);
            preg_match_all('#<p class="sidebar-title"[^>]*>([^<]+)</p>#', $this->get()->body, $found);
            $this->assertSame($expected, $found[1], "$role :");
        }
    }

    public function test_the_bar_of_a_holder_and_of_the_ministry_lists_their_own_pages_first(): void
    {
        $bars = [
            [2, 'user', 'holder', 1, ['Accueil', 'Mes intentions', 'Mes projets', 'Appels ouverts', 'Comment ça marche']],
            // The ministry's home page is the dashboard: no "Accueil", and the presentation of the platform is left to the footer.
            [4, 'ministry', 'ministry', null, ['Tableau de bord', 'Tableau des projets', 'Analyse des échecs', 'Partenaires', 'Carte', 'Appels ouverts']],
        ];
        foreach ($bars as [$id, $username, $role, $institution, $expected]) {
            $this->actingAs($id, $username, $role, $institution);
            $body = $this->get(['controller' => 'call', 'action' => 'open'])->body;
            preg_match_all('#<a class="nav-link[^>]*>([^<]+)</a>#', $body, $found);
            $this->assertSame($expected, $found[1], "$role :");
        }
    }

    public function test_a_page_inside_a_section_marks_the_entry_of_its_section(): void
    {
        $this->actingAs(4, 'ministry', 'ministry');
        $entry = 'href="index.php?controller=analysis&amp;action=index" aria-current=';
        $this->assertSee($entry . '"page"', $this->get(['controller' => 'analysis', 'action' => 'index']));
        $this->assertSee($entry . '"true"', $this->get(['controller' => 'analysis', 'action' => 'help']));

        // A page with its own entry marks that one only.
        $this->actingAs(3, 'manager', 'manager', 1);
        $this->assertSame(1, substr_count($this->get(['controller' => 'manager', 'action' => 'followup'])->body, 'aria-current='));
    }
}
