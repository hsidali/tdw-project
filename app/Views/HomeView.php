<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** The public home page. */
final class HomeView extends View
{
    public function __construct(
        private string $siteName,
        private string $intro,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<section class="hero">
    <h1>{{siteName}}</h1>
    <p>{{intro}}</p>
</section>
HTML, ['siteName' => $this->siteName, 'intro' => $this->intro]);
    }
}
