<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/**
 * The frame of a logged-in account: a sidebar with the site name, the pages
 * and, at the bottom, the account's own menu. Below 1200 px it slides in
 * (Bootstrap's offcanvas) from the button of a slim bar.
 */
final class AccountFrameView extends View
{
    /** @param array<int, View> $body */
    public function __construct(
        private string $siteName,
        private View $menu,
        private View $accountMenu,
        private array $body,
        private View $footer,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<header class="site-header topbar d-xl-none">
    <div class="navbar container-fluid flex-nowrap justify-content-start px-3" data-bs-theme="dark">
        <button class="navbar-toggler me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Afficher le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">{{mark}}<span>{{siteName}}</span></a>
    </div>
</header>
<div class="app-frame flex-grow-1">
    <div class="sidebar offcanvas-xl offcanvas-start" tabindex="-1" id="sidebar" aria-label="Menu">
        <div class="sidebar-head">
            <a class="sidebar-brand" href="index.php">{{mark}}<span>{{siteName}}</span></a>
            <button type="button" class="btn-close btn-close-white d-xl-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer le menu"></button>
        </div>
        <nav class="sidebar-pages" aria-label="Menu principal">{{menu}}</nav>
        {{accountMenu}}
    </div>
    <div class="app-page">
        <main id="content" class="app-content flex-grow-1">
            {{body}}
        </main>
        {{footer}}
    </div>
</div>
HTML, [
            'mark' => new BrandMarkView(), 'siteName' => $this->siteName, 'menu' => $this->menu,
            'accountMenu' => $this->accountMenu, 'body' => $this->body, 'footer' => $this->footer,
        ]);
    }
}
