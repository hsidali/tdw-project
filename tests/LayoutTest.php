<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

/** The shared layout: local assets only, a menu that works on a phone. */
final class LayoutTest extends TestCase
{
    public function test_the_layout_links_the_local_bootstrap_files_and_its_own_stylesheet(): void
    {
        $response = $this->get();

        $this->assertSee('<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">', $response);
        $this->assertSee('<link rel="stylesheet" href="assets/css/style.css">', $response);
        $this->assertSee('<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>', $response);
        foreach (['bootstrap.min.css', 'bootstrap.bundle.min.js'] as $file) {
            $this->assertTrue(is_file(dirname(__DIR__) . "/assets/vendor/bootstrap/$file"), "Fichier $file absent.");
        }
    }

    public function test_no_page_loads_a_stylesheet_or_script_from_another_host(): void
    {
        $pages = [[], ['controller' => 'call', 'action' => 'open'], ['controller' => 'auth', 'action' => 'login'], ['controller' => 'nowhere']];
        $this->actingAs(1, 'admin', 'admin');
        $pages[] = ['controller' => 'admin', 'action' => 'index'];
        $pages[] = ['controller' => 'profile', 'action' => 'edit'];

        foreach ($pages as $query) {
            $body = $this->get($query)->body;
            $external = preg_match('#<(link|script)\b[^>]*\b(href|src)="(https?:)?//#i', $body);
            $this->assertSame(0, $external, 'Ressource externe dans ' . json_encode($query) . '.');
        }
    }

    public function test_the_menu_collapses_behind_an_accessible_toggle_button(): void
    {
        $response = $this->get();

        $this->assertSee('<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Afficher le menu">', $response);
        $this->assertSee('id="main-menu"', $response);
    }

    public function test_a_manager_and_an_admin_get_a_sidebar_that_slides_in_on_a_narrow_screen(): void
    {
        $this->assertDontSee('id="sidebar"', $this->get());

        $this->actingAs(1, 'admin', 'admin');
        $this->assertSee('id="sidebar"', $this->get());

        $this->actingAs(3, 'manager', 'manager', 1);
        $response = $this->get();
        $this->assertSee('data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Afficher le menu"', $response);
        $this->assertSee('id="sidebar"', $response);
        $this->assertDontSee('id="main-menu"', $response);

        // The site name, the pages and the account all sit in the sidebar, before the page itself.
        $sidebar = strstr(strstr($response->body, 'id="sidebar"'), '<main', true);
        foreach (['Plateforme nationale de suivi des projets', 'Tableau de bord', 'manager · Gestionnaire', 'controller=profile&amp;action=edit', 'action="index.php?controller=auth&amp;action=logout"'] as $text) {
            $this->assertTrue(str_contains($sidebar, $text), "« $text » n'est pas dans la barre latérale.");
        }
    }

    public function test_a_holder_and_the_ministry_get_a_bar_with_their_pages_and_their_account(): void
    {
        foreach ([[2, 'user', 'holder', 1, 'user · Porteur'], [4, 'ministry', 'ministry', null, 'ministry · Ministère']] as [$id, $username, $role, $institution, $who]) {
            $this->actingAs($id, $username, $role, $institution);
            $response = $this->get(['controller' => 'call', 'action' => 'open']);
            $this->assertDontSee('id="sidebar"', $response);

            $bar = strstr(strstr($response->body, 'id="main-menu"'), '<main', true);
            foreach (['Appels ouverts', $who, 'controller=profile&amp;action=edit', 'action="index.php?controller=auth&amp;action=logout"', 'data-theme-toggle'] as $text) {
                $this->assertTrue(str_contains($bar, $text), "« $text » n'est pas dans la barre ($role).");
            }
        }
    }

    public function test_the_current_page_is_marked_in_the_menu(): void
    {
        $response = $this->get(['controller' => 'call', 'action' => 'open']);

        $this->assertSee('href="index.php?controller=call&amp;action=open" aria-current="page"', $response);
        $this->assertDontSee('href="index.php" aria-current="page"', $response);
    }

    public function test_a_flash_message_is_shown_once_as_a_success_alert(): void
    {
        $this->actingAs(2, 'user', 'holder', 1);
        $this->post(['controller' => 'profile', 'action' => 'edit'], [
            'full_name' => 'Amine Benali', 'phone' => '+213 550 00 00 02', 'current_password' => 'user',
            'new_password' => '', 'new_password_confirm' => '',
        ]);

        $this->assertSee('<div class="alert alert-success" role="status">Aucune modification.</div>', $this->get());
        $this->assertDontSee('Aucune modification.', $this->get());
    }
}
