<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\View;

/**
 * The frame of a logged-in account: a slim bar with the site name and the
 * account's own menu, and the pages in a sidebar. Below 1200 px the sidebar
 * slides in from the menu button (Bootstrap's offcanvas).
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
<header class="site-header topbar">
    <div class="navbar container-fluid flex-nowrap px-3 px-xl-4" data-bs-theme="dark">
        <button class="navbar-toggler d-xl-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Afficher le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">{{mark}}<span>{{siteName}}</span></a>
        {{accountMenu}}
    </div>
</header>
<div class="app-frame flex-grow-1">
    <div class="sidebar offcanvas-xl offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebar-label">
        <div class="offcanvas-header">
            <p class="offcanvas-title fw-bold mb-0" id="sidebar-label">Menu</p>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Fermer le menu"></button>
        </div>
        <nav class="offcanvas-body" aria-label="Menu principal">{{menu}}</nav>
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
