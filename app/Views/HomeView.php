<?php
declare(strict_types=1);

namespace App\Views;

use App\Core\Url;
use App\Core\View;
use DateTimeImmutable;

/**
 * The public home page: a hero with the platform's name and introduction,
 * the next open calls as cards, and a short "how it works" strip.
 */
final class HomeView extends View
{
    /**
     * @param array<int, array<string, mixed>> $calls   the calls to show as cards (Call::openOn() rows)
     * @param int                              $openCount how many calls are open in all
     */
    public function __construct(
        private string $siteName,
        private string $intro,
        private bool $loggedIn,
        private array $calls,
        private int $openCount,
        private DateTimeImmutable $today,
    ) {
    }

    public function render(): string
    {
        $cards = array_map(fn(array $call) => new CallCardView($call, $this->today), $this->calls);
        $steps = [
            new StepView('1', 'Créez votre compte', 'Inscrivez-vous avec votre adresse e-mail et choisissez votre établissement.'),
            new StepView('2', 'Déclarez vos projets', 'Indiquez où en est chaque projet, avec la date à laquelle l\'étape a réellement eu lieu.'),
            new StepView('3', 'Le ministère supervise', 'Les données nationales aident à comprendre pourquoi les projets aboutissent ou non.'),
        ];

        return $this->fill(<<<'HTML'
<section class="hero" aria-labelledby="hero-title">
    {{art}}
    <div class="hero-body">
        <p class="hero-kicker">Enseignement supérieur et recherche · Algérie</p>
        <h1 id="hero-title">{{siteName}}</h1>
        <p class="hero-lead">{{intro}}</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a class="btn btn-light btn-lg" href="{{calls}}">Voir les appels ouverts</a>
            {{secondary}}
        </div>
        <p class="hero-count"><strong>{{count}}</strong> {{countLabel}}</p>
    </div>
</section>

<section class="home-section" aria-labelledby="calls-title">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-2 mb-4">
        <div>
            <h2 id="calls-title" class="section-title mb-1">Appels ouverts</h2>
            <p class="text-body-secondary mb-0">Les prochaines échéances, de la plus proche à la plus lointaine.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{calls}}">Tous les appels</a>
    </div>
    {{cards}}
</section>

<section class="home-section" aria-labelledby="how-title">
    <h2 id="how-title" class="section-title mb-4">Comment ça marche</h2>
    <ol class="row row-cols-1 row-cols-md-3 g-4 list-unstyled mb-0">{{steps}}</ol>
</section>
HTML, [
            'art'        => new HeroArtView(),
            'siteName'   => $this->siteName,
            'intro'      => $this->intro,
            'calls'      => Url::to('call', 'open'),
            'secondary'  => $this->loggedIn
                ? []
                : new HeroLinkView(Url::to('auth', 'signup'), 'Créer un compte'),
            'count'      => (string) $this->openCount,
            'countLabel' => $this->openCount === 1 ? 'appel ouvert en ce moment' : 'appels ouverts en ce moment',
            'cards'      => $cards === []
                ? new AlertView('success', 'Aucun appel ouvert pour le moment. Revenez bientôt.')
                : new CardGridView($cards),
            'steps'      => $steps,
        ]);
    }
}
