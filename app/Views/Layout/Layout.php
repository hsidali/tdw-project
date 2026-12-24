<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\AccessPolicy;
use App\Core\View;
use App\Views\Components\Ui\AlertView;

/**
 * The shared page: the <head>, then the frame around the content (menu,
 * flash message, footer). Managers and admins, who have many pages, get
 * AccountFrameView (a sidebar); everybody else gets BarFrameView.
 *
 * Bootstrap is a local copy (assets/vendor/bootstrap); style.css holds the
 * platform's own look on top of it. theme.js comes first: it picks the light
 * or dark colours before anything is drawn.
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
    <script src="assets/js/theme.js"></script>
    <link rel="preload" href="assets/vendor/inter-tight/inter-tight-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/vendor/bootstrap/bootstrap.bundle.min.js" defer></script>
    <script src="assets/vendor/jquery/jquery-3.7.1.min.js" defer></script>
    <script src="assets/js/call-filter.js" defer></script>
    <script src="assets/js/confirm.js" defer></script>
    <script src="assets/js/budget-block.js" defer></script>
    <script src="assets/js/open-modal.js" defer></script>
    <script src="assets/js/decision-form.js" defer></script>
    <script src="assets/js/correction-form.js" defer></script>
    <script src="assets/js/cause-other.js" defer></script>
    <script src="assets/js/partner-search.js" defer></script>
    <script src="assets/js/table-filters.js" defer></script>
</head>
<body class="d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable skip-link" href="#content">Aller au contenu</a>
    {{frame}}
</body>
</html>
HTML, [
            'csrfToken' => $this->csrfToken,
            'title'     => $this->title,
            'siteName'  => $this->siteName,
            'frame'     => $this->manages() ? $this->sidebarFrame($this->account) : $this->barFrame(),
        ]);
    }

    /** Whether the account runs an institution or the platform: too many pages for a bar. */
    private function manages(): bool
    {
        return $this->policy->allows($this->account, 'institution.manage') || $this->policy->allows($this->account, 'admin.panel');
    }

    /** A visitor, a holder or the ministry: a few pages, in a bar at the top. */
    private function barFrame(): View
    {
        return new BarFrameView(
            $this->siteName,
            new MenuView($this->account, $this->currentRoute, $this->policy, false),
            $this->account === null ? new VisitorButtonsView() : new AccountMenuView($this->account, $this->currentRoute, $this->csrfToken, true),
            $this->body(),
            $this->footer(),
            $this->account !== null,
        );
    }

    /** A manager or an admin: titled groups in a sidebar, with the account's name and logout at the bottom. */
    private function sidebarFrame(array $account): View
    {
        return new AccountFrameView(
            $this->siteName,
            new MenuView($account, $this->currentRoute, $this->policy, true),
            new AccountMenuView($account, $this->currentRoute, $this->csrfToken, false),
            $this->body(),
            $this->footer(),
        );
    }

    /** @return array<int, View> the message left by the previous page, then the page */
    private function body(): array
    {
        return $this->flash === null ? [$this->content] : [new AlertView('success', $this->flash), $this->content];
    }

    private function footer(): View
    {
        return new FooterView($this->siteName, $this->year, $this->account !== null);
    }
}
