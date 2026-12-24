<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Card\CallCardView;
use App\Views\Components\Card\CardGridView;
use App\Views\Components\Card\ProgramCardView;
use App\Views\Components\Home\FaqItemView;
use App\Views\Components\Home\FolderView;
use App\Views\Components\Home\HeroLinkView;
use App\Views\Components\Home\InstitutionChipView;
use App\Views\Components\Home\InviteBandView;
use App\Views\Components\Home\StatView;
use App\Views\Components\Home\StepView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\LogoView;
use DateTimeImmutable;

/**
 * The public home page, top to bottom: the name of the platform beside a
 * folder of the next calls, the key figures, the open calls, how the platform
 * works, the funding programs, the institutions on it and a short FAQ.
 * Visitors also get an invitation to sign up, right under the open calls.
 */
final class HomeView extends View
{
    /**
     * @param array<int, array<string, mixed>> $calls        the calls to show as cards (Call::openOn() rows)
     * @param int                              $openCount    how many calls are open in all
     * @param array<int, array<string, mixed>> $programs     FundingProgram::listActive() rows
     * @param array<int, array<string, mixed>> $institutions Institution::selectable() rows
     */
    public function __construct(
        private string $siteName,
        private string $intro,
        private bool $loggedIn,
        private array $calls,
        private int $openCount,
        private DateTimeImmutable $today,
        private array $programs,
        private array $institutions,
    ) {
    }

    public function render(): string
    {
        $steps = [
            new StepView('1', 'Créez votre compte', 'Inscrivez-vous avec votre adresse e-mail et choisissez votre établissement.'),
            new StepView('2', 'Déclarez vos projets', 'Indiquez où en est chaque projet, avec la date à laquelle l\'étape a réellement eu lieu.'),
            new StepView('3', 'Le ministère supervise', 'Les données nationales aident à comprendre pourquoi les projets aboutissent ou non.'),
        ];
        $faq = [
            new FaqItemView('faq-1', 'À quoi sert la plateforme ?', 'Elle enregistre les déclarations des porteurs de projets pour que le ministère puisse suivre où en sont les projets de coopération et de recherche, et comprendre pourquoi ils réussissent ou échouent.', true),
            new FaqItemView('faq-2', 'Puis-je y déposer mon dossier de candidature ?', 'Non. L\'envoi d\'un projet à un financeur se fait en dehors de la plateforme ; vous ne faites que déclarer que vous l\'avez fait, et à quelle date.'),
            new FaqItemView('faq-3', 'Mon compte est-il actif tout de suite ?', 'Après la confirmation de votre adresse e-mail, selon votre établissement, le compte est actif immédiatement ou attend la validation du gestionnaire de l\'établissement.'),
            new FaqItemView('faq-4', 'Qui voit mes déclarations ?', 'Le gestionnaire de votre établissement, le ministère et les administrateurs de la plateforme. Elles ne sont jamais publiques : sans compte, on ne voit que les appels ouverts.'),
        ];

        return $this->fill(<<<'HTML'
<section class="hero" aria-labelledby="hero-title">
    <div>
        <h1 id="hero-title">{{siteName}}</h1>
        <p class="hero-lead">{{intro}}</p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a class="btn btn-primary btn-lg" href="{{callsUrl}}">Voir les appels ouverts</a>
            {{secondary}}
        </div>
    </div>
    {{folder}}
</section>

<ul class="stats list-unstyled" aria-label="La plateforme en chiffres">{{stats}}</ul>

<section class="home-section" aria-labelledby="calls-title">
    <div class="section-head">
        <div>
            <h2 id="calls-title" class="section-title mb-0">Appels ouverts</h2>
            <p>De l'échéance la plus proche à la plus lointaine.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{callsUrl}}">Tous les appels</a>
    </div>
    {{cards}}
</section>

{{invite}}

<section class="home-section" aria-labelledby="how-title">
    <div class="section-head">
        <h2 id="how-title" class="section-title mb-0">Comment ça marche</h2>
        <a class="btn btn-outline-primary" href="{{howUrl}}">Intention ou projet ?</a>
    </div>
    <ol class="route">{{steps}}</ol>
</section>

<section class="home-section split" aria-labelledby="programs-title">
    <div>
        <h2 id="programs-title" class="section-title mb-0">Programmes de financement</h2>
        <p>Ceux dont les appels sont suivis sur la plateforme.</p>
    </div>
    <ul class="directory">{{programs}}</ul>
</section>

<section class="home-section" aria-labelledby="institutions-title">
    <div class="section-head">
        <div>
            <h2 id="institutions-title" class="section-title mb-0">Établissements</h2>
            <p>Ceux où l'on peut s'inscrire.</p>
        </div>
    </div>
    <ul class="chips list-unstyled">{{institutions}}</ul>
</section>

<section class="home-section split" aria-labelledby="faq-title">
    <h2 id="faq-title" class="section-title mb-0">Questions fréquentes</h2>
    <div class="accordion faq" id="faq">{{faq}}</div>
</section>
HTML, [
            'folder'       => new FolderView($this->calls),
            'siteName'     => $this->siteName,
            'intro'        => $this->intro,
            'callsUrl'     => Url::to('call', 'open'),
            'howUrl'       => Url::to('home', 'how'),
            'secondary'    => $this->loggedIn ? [] : new HeroLinkView(Url::to('auth', 'signup'), 'Créer un compte'),
            'stats'        => [
                new StatView((string) $this->openCount, $this->openCount === 1 ? 'appel ouvert' : 'appels ouverts'),
                new StatView((string) count($this->programs), count($this->programs) === 1 ? 'programme de financement' : 'programmes de financement'),
                new StatView((string) count($this->institutions), count($this->institutions) === 1 ? 'établissement' : 'établissements'),
            ],
            'cards'        => $this->calls === []
                ? new EmptyStateView('Aucun appel ouvert pour le moment. Revenez bientôt.')
                : new CardGridView(array_map(fn(array $call) => new CallCardView($call, $this->today), $this->calls)),
            'programs'     => array_map(fn(array $p) => new ProgramCardView($p), $this->programs),
            'steps'        => $steps,
            'institutions' => array_map(fn(array $i) => new InstitutionChipView($i['acronym'], $i['name'], new LogoView('institution', $i['id'], $i['logo_path'])), $this->institutions),
            'faq'          => $faq,
            'invite'       => $this->loggedIn ? [] : new InviteBandView(),
        ]);
    }
}
