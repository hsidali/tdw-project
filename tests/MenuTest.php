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

            $response = $this->get();

            $this->assertSee("$username · $label", $response);
            $this->assertSee(self::PROFILE_LINK, $response);
            $seesAdmin ? $this->assertSee(self::ADMIN_LINK, $response) : $this->assertDontSee(self::ADMIN_LINK, $response);
            $this->assertDontSee('href="index.php?controller=auth&amp;action=login"', $response);
        }
    }
}
