<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class AccessTest extends TestCase
{
    private const ADMIN_PAGE = ['controller' => 'admin', 'action' => 'index'];

    public function test_anonymous_visitor_is_redirected_to_login_from_a_protected_page(): void
    {
        $this->assertRedirect('index.php?controller=auth&action=login', $this->get(self::ADMIN_PAGE));
    }

    public function test_holder_is_refused_the_admin_page_with_403(): void
    {
        $this->actingAs(2, 'user', 'holder');

        $response = $this->get(self::ADMIN_PAGE);

        $this->assertStatus(403, $response);
        $this->assertSee('Erreur 403', $response);
        $this->assertDontSee('followup_quiet_days', $response);
    }

    public function test_holder_who_logged_in_is_refused_the_admin_page(): void
    {
        $this->post(['controller' => 'auth', 'action' => 'login'], ['username' => 'user', 'password' => 'user']);

        $this->assertStatus(403, $this->get(self::ADMIN_PAGE));
    }

    public function test_manager_and_ministry_are_refused_the_admin_page(): void
    {
        foreach ([[3, 'manager', 'manager', 1], [4, 'ministry', 'ministry', null]] as [$id, $username, $role, $institution]) {
            $this->actingAs($id, $username, $role, $institution);

            $this->assertStatus(403, $this->get(self::ADMIN_PAGE));
        }
    }

    public function test_admin_opens_the_admin_page_and_sees_the_settings(): void
    {
        $this->actingAs(1, 'admin', 'admin');

        $response = $this->get(self::ADMIN_PAGE);

        $this->assertStatus(200, $response);
        $this->assertSee('followup_quiet_days', $response);
        $this->assertSee('<td>60</td>', $response);
    }

    public function test_superadmin_opens_the_admin_page(): void
    {
        $this->actingAs(5, 'root', 'superadmin');

        $this->assertStatus(200, $this->get(self::ADMIN_PAGE));
    }

    public function test_login_page_is_public_and_its_form_carries_the_csrf_token(): void
    {
        $response = $this->get(['controller' => 'auth', 'action' => 'login']);

        $this->assertStatus(200, $response);
        $this->assertSee('<form method="post"', $response);
        $this->assertSee('name="csrf_token" value="' . $this->csrfToken() . '"', $response);
    }

    public function test_get_on_a_post_only_route_returns_405(): void
    {
        $this->actingAs(2, 'user', 'holder');

        $this->assertStatus(405, $this->get(['controller' => 'auth', 'action' => 'logout']));
    }
}
