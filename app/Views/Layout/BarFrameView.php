<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/** The frame of a visitor, a holder or the ministry: a bar with the menu, collapsed behind a button on narrow screens. */
final class BarFrameView extends View
{
    /**
     * @param View             $tools   what sits at the end of the bar: the visitor's buttons, or the account's menu
     * @param array<int, View> $body
     * @param bool             $account a logged-in account's pages are wider than the public ones
     */
    public function __construct(
        private string $siteName,
        private View $menu,
        private View $tools,
        private array $body,
        private View $footer,
        private bool $account,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<header class="{{headerClass}}">
    <nav class="navbar navbar-expand-xl" aria-label="Menu principal">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">{{mark}}<span>{{siteName}}</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Afficher le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="main-menu">
                <ul class="navbar-nav me-auto">{{menu}}</ul>
                {{tools}}
            </div>
        </div>
    </nav>
</header>
<main id="content" class="{{mainClass}} flex-grow-1">
    {{body}}
</main>
{{footer}}
HTML, [
            'mark' => new BrandMarkView(), 'siteName' => $this->siteName, 'menu' => $this->menu,
            'tools' => $this->tools, 'body' => $this->body, 'footer' => $this->footer,
            'headerClass' => $this->account ? 'site-header account-bar' : 'site-header',
            'mainClass'   => $this->account ? 'app-content under-bar' : 'container py-4 py-lg-5',
        ]);
    }
}
