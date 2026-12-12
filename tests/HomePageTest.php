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
}
