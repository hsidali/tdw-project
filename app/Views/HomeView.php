<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;

/** The public home page: the platform's name, its introduction text, and where to go next. */
final class HomeView extends View
{
    public function __construct(
        private string $siteName,
        private string $intro,
        private bool $loggedIn,
    ) {
    }

    public function render(): string
    {
        $template = <<<'HTML'
<section class="home-intro">
    <h1>{{siteName}}</h1>
    <p class="lead-text">{{intro}}</p>
    <div class="d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-primary" href="{{calls}}">Voir les appels ouverts</a>
HTML;
        if (!$this->loggedIn) {
            $template .= "\n        <a class=\"btn btn-outline-primary\" href=\"{{login}}\">Se connecter</a>";
        }
        $template .= "\n    </div>\n</section>";

        return $this->fill($template, [
            'siteName' => $this->siteName,
            'intro'    => $this->intro,
            'calls'    => Url::to('call', 'open'),
            'login'    => Url::to('auth', 'login'),
        ]);
    }
}
