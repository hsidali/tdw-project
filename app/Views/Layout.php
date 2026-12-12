<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\View;

/** The shared page frame: header with the menu, main content, footer. */
final class Layout extends View
{
    public function __construct(
        private string $siteName,
        private string $title,
        private View $content,
        private ?array $account,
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="brand" href="index.php">{{siteName}}</a>
        <nav class="menu">{{menu}}</nav>
    </header>
    <main class="container">
        {{content}}
    </main>
    <footer class="site-footer">
        <p>© {{year}} {{siteName}} · Ministère de l'Enseignement supérieur et de la Recherche scientifique</p>
    </footer>
</body>
</html>
HTML, [
            'csrfToken' => $this->csrfToken,
            'title'     => $this->title,
            'siteName'  => $this->siteName,
            'menu'      => new MenuView($this->account, $this->csrfToken),
            'content'   => $this->content,
            'year'      => $this->year,
        ]);
    }
}
