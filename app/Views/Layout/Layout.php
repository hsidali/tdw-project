<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\AccessPolicy;
use App\Core\View;
use App\Views\Components\Ui\AlertView;

/**
 * The shared page frame: a header with the site name and the role-based
 * menu (collapsed behind a button on narrow screens), the page content
 * with the flash message above it, and the footer.
 *
 * Bootstrap is a local copy (assets/vendor/bootstrap); style.css holds the
 * platform's own colours and adjustments on top of it.
 */
final class Layout extends View
{
    public function __construct(
        private string $siteName,
        private string $title,
        private View $content,
        private ?array $account,
        private string $currentRoute,
        private AccessPolicy $policy,
        private ?string $flash,
        private string $csrfToken,
        private int $year,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{csrfToken}}">
    <title>{{title}} · {{siteName}}</title>
    <link rel="icon" type="image/svg+xml" href="assets/img/favicon.svg">
    <meta name="theme-color" content="#0b5d3b">
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
    <script src="assets/vendor/jquery/jquery-3.7.1.min.js" defer></script>
    <script src="assets/js/call-filter.js" defer></script>
    <script src="assets/js/confirm.js" defer></script>
    <script src="assets/js/budget-block.js" defer></script>
    <script src="assets/js/open-modal.js" defer></script>
    <script src="assets/js/decision-form.js" defer></script>
    <script src="assets/js/cause-other.js" defer></script>
    <script src="assets/js/partner-search.js" defer></script>
    <script src="assets/js/table-filters.js" defer></script>
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable skip-link" href="#content">Aller au contenu</a>
    <header class="site-header">
        <nav class="navbar navbar-expand-xl" data-bs-theme="dark" aria-label="Menu principal">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">{{mark}}<span>{{siteName}}</span></a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#main-menu" aria-controls="main-menu" aria-expanded="false" aria-label="Afficher le menu">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="main-menu">
                    {{menu}}
                </div>
            </div>
        </nav>
    </header>
    <main id="content" class="container flex-grow-1 py-4 py-lg-5">
        {{flash}}
        {{content}}
    </main>
    {{footer}}
</body>
</html>
HTML, [
            'csrfToken' => $this->csrfToken,
            'title'     => $this->title,
            'siteName'  => $this->siteName,
            'menu'      => new MenuView($this->account, $this->currentRoute, $this->policy, $this->csrfToken),
            'flash'     => $this->flash === null ? [] : new AlertView('success', $this->flash),
            'content'   => $this->content,
            'mark'      => new BrandMarkView(),
            'footer'    => new FooterView($this->siteName, $this->year, $this->account !== null),
        ]);
    }
}
