<?php
declare(strict_types=1);

namespace Tests;

use Tests\Support\TestCase;

final class RoutingTest extends TestCase
{
    public function test_unknown_controller_returns_a_404_page_in_the_layout(): void
    {
        $response = $this->get(['controller' => 'nowhere', 'action' => 'index']);

        $this->assertStatus(404, $response);
        $this->assertSee('Erreur 404', $response);
        $this->assertSee('<footer', $response);
    }

    public function test_unknown_action_of_a_known_controller_returns_404(): void
    {
        $this->assertStatus(404, $this->get(['controller' => 'home', 'action' => 'nothing']));
    }

    public function test_the_route_shown_on_the_404_page_is_escaped(): void
    {
        $response = $this->get(['controller' => '<script>alert(1)</script>', 'action' => 'x']);

        $this->assertStatus(404, $response);
        $this->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', $response);
        $this->assertDontSee('<script>alert(1)</script>', $response);
    }

    public function test_array_in_the_query_string_is_treated_as_an_unknown_route(): void
    {
        $this->assertStatus(404, $this->get(['controller' => ['home'], 'action' => 'index']));
    }
}
