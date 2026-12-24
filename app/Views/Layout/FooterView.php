<?php
declare(strict_types=1);

namespace App\Views\Layout;

use App\Core\Url;
use App\Core\View;

/** The page footer: who runs the platform, where to go, and the year. */
final class FooterView extends View
{
    public function __construct(private string $siteName, private int $year, private bool $loggedIn)
    {
    }

    public function render(): string
    {
        $links = [
            new FooterLinkView(Url::to('home'), 'Accueil'),
            new FooterLinkView(Url::to('call', 'open'), 'Appels ouverts'),
            new FooterLinkView(Url::to('home', 'how'), 'Comment ça marche'),
        ];
        if ($this->loggedIn) {
            $links[] = new FooterLinkView(Url::to('profile', 'edit'), 'Mon profil');
        } else {
            $links[] = new FooterLinkView(Url::to('auth', 'login'), 'Connexion');
            $links[] = new FooterLinkView(Url::to('auth', 'signup'), 'Inscription');
        }

        return $this->fill(<<<'HTML'
<footer class="site-footer">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-md-7">
                <p class="footer-title mb-1">{{siteName}}</p>
                <p class="mb-0">Ministère de l'Enseignement supérieur et de la Recherche scientifique. La plateforme enregistre les déclarations des porteurs de projets ; elle n'est ni un outil de gestion de projet ni un portail de dépôt.</p>
            </div>
            <nav class="col-md-5" aria-label="Liens du pied de page">
                <p class="footer-title mb-1">Navigation</p>
                <ul class="list-unstyled mb-0 footer-links">{{links}}</ul>
            </nav>
        </div>
        <hr class="my-3">
        <p class="mb-0 small">© {{year}} {{siteName}}</p>
    </div>
</footer>
HTML, ['siteName' => $this->siteName, 'year' => $this->year, 'links' => $links]);
    }
}
