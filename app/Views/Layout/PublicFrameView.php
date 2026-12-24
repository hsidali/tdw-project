<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\Url;
use App\Core\View;

/** The frame of a visitor: a bar with the menu, collapsed behind a button on narrow screens. */
final class PublicFrameView extends View
{
    /** @param array<int, View> $body */
    public function __construct(private string $siteName, private View $menu, private array $body, private View $footer)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<header class="site-header">
    <nav class="navbar navbar-expand-xl" aria-label="Menu principal">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">{{mark}}<span>{{siteName}}</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Afficher le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="main-menu">
                <ul class="navbar-nav me-auto">{{menu}}</ul>
                <div class="d-flex flex-wrap align-items-center gap-2 my-2 my-xl-0">
                    {{theme}}
                    <a class="btn btn-outline-primary" href="{{signup}}">Inscription</a>
                    <a class="btn btn-primary" href="{{login}}">Connexion</a>
                </div>
            </div>
        </div>
    </nav>
</header>
<main id="content" class="container flex-grow-1 py-4 py-lg-5">
    {{body}}
</main>
{{footer}}
HTML, [
            'mark' => new BrandMarkView(), 'theme' => new ThemeButtonView(), 'siteName' => $this->siteName, 'menu' => $this->menu,
            'signup' => Url::to('auth', 'signup'), 'login' => Url::to('auth', 'login'),
            'body' => $this->body, 'footer' => $this->footer,
        ]);
    }
}
