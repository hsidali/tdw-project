<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class CsrfTest extends TestCase
{
    private const LOGOUT = ['controller' => 'auth', 'action' => 'logout'];

    public function test_logout_with_the_session_token_ends_the_session(): void
    {
        $this->actingAs(2, 'user', 'holder');

        $response = $this->post(self::LOGOUT);

        $this->assertRedirect('index.php', $response);
        $this->assertSee('Connexion', $this->get()); // menu shows the anonymous entries again
        $this->assertDontSee('Déconnexion', $this->get());
    }

    public function test_post_without_a_token_is_refused_and_changes_nothing(): void
    {
        $this->actingAs(2, 'user', 'holder');

        $response = $this->post(self::LOGOUT, ['csrf_token' => null]);

        $this->assertStatus(403, $response);
        $this->assertSee('Jeton de sécurité invalide', $response);
        $this->assertSee('Déconnexion', $this->get()); // still logged in
    }

    public function test_post_with_a_wrong_token_is_refused(): void
    {
        $this->actingAs(2, 'user', 'holder');
        $this->csrfToken(); // the session has a token, but the form sends another one

        $this->assertStatus(403, $this->post(self::LOGOUT, ['csrf_token' => str_repeat('a', 64)]));
    }

    public function test_logged_in_menu_has_a_logout_form_carrying_the_token(): void
    {
        $this->actingAs(2, 'user', 'holder');
        $token = $this->csrfToken();

        $response = $this->get();

        $this->assertSee('action="index.php?controller=auth&amp;action=logout"', $response);
        $this->assertSee('name="csrf_token" value="' . $token . '"', $response);
    }
}
