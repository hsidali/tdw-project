<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Models\HelpRequest;
use App\Models\ProjectFilters;
use App\Views\Components\Home\ChoiceCardView;
use App\Views\Components\Home\InviteBandView;
use App\Views\Components\Home\StepView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\PageHeaderView;

/**
 * The public "how it works" page: whether to declare an intention or a
 * project, what a declaration is, how to ask for help, and who reads it all.
 * Visitors also get the invitation to sign up.
 */
final class HowItWorksView extends View
{
    public function __construct(private bool $loggedIn)
    {
    }

    public function render(): string
    {
        $states = ProjectFilters::STATES;

        return $this->fill(<<<'HTML'
{{header}}

<section aria-labelledby="choice-title">
    <h2 id="choice-title" class="section-title mb-2">Intention ou projet ?</h2>
    <p class="text-body-secondary mb-4">Tout dépend de l'avancement de votre idée.</p>
    <div class="row row-cols-1 row-cols-lg-2 g-4">{{choices}}</div>
</section>

<section class="home-section" aria-labelledby="declarations-title">
    <h2 id="declarations-title" class="section-title mb-3">Déclarer où en est un projet</h2>
    <p class="prose mb-4">Une déclaration dit quelle étape le projet a atteinte, avec la date à laquelle l'étape a réellement eu lieu. Vous pouvez sauter des étapes.</p>
    <ol class="route mt-5 mb-5">{{states}}</ol>
    <p class="prose">Vous avez déclaré une soumission par erreur ? Vous pouvez l'annuler, en donnant le motif, tant que le projet est encore à l'étape «&nbsp;{{submitted}}&nbsp;».</p>
    <p class="prose mb-0">Un projet ne se supprime pas : quand vous le mettez de côté, vous l'archivez. S'il n'a jamais été soumis, vous indiquez pourquoi.</p>
</section>

<section class="home-section split" aria-labelledby="help-title">
    <h2 id="help-title" class="section-title mb-3">Demander de l'aide</h2>
    <div>
    <p class="prose mb-4">Pour une intention comme pour un projet, vous choisissez ce dont vous avez besoin et vous écrivez un message.</p>
    <ul class="prose">{{needs}}</ul>
    <p class="prose mb-0">Le gestionnaire de votre établissement reçoit la demande et indique où elle en est : ouverte, contactée ou clôturée. L'aide elle-même se donne en dehors de la plateforme.</p>
    </div>
</section>

<section class="home-section split" aria-labelledby="privacy-title">
    <h2 id="privacy-title" class="section-title mb-3">Qui voit vos déclarations ?</h2>
    <p class="prose mb-0">Vos intentions et vos projets ne sont jamais publics. Seuls vous, le gestionnaire de votre établissement, le ministère et les administrateurs de la plateforme peuvent les lire. Le gestionnaire peut aussi les mettre à jour à votre place. Sans compte, on ne voit que <a href="{{callsUrl}}">les appels ouverts</a>.</p>
</section>

{{invite}}
HTML, [
            'header'  => new PageHeaderView('Comment ça marche', 'La plateforme enregistre ce que les porteurs déclarent sur leurs projets : où ils en sont, et pourquoi ils aboutissent ou non. Elle ne sert ni à gérer un projet, ni à déposer un dossier.'),
            'choices' => [
                new ChoiceCardView('Une intention', 'J\'ai une idée, mais je ne sais pas encore comment en faire une candidature.', [
                    'Un titre et quelques lignes suffisent. Le type, le programme et l\'appel sont facultatifs.',
                    'Elle signale que vous pourriez avoir besoin d\'aide, et vous permet d\'en demander.',
                    'Quand l\'idée prend forme, vous la convertissez en projet. Si vous y renoncez, vous indiquez pourquoi.',
                ]),
                new ChoiceCardView('Un projet', 'Je prépare un dossier pour un financeur, ou je l\'ai déjà envoyé.', [
                    'Un titre, une portée (nationale ou internationale) et un type suffisent pour commencer.',
                    'Vous déclarez où il en est, jusqu\'à la décision du financeur.',
                    'Il ne vient pas forcément d\'une intention. Si le dossier est déjà parti, créez le projet en brouillon, puis déclarez la soumission avec sa vraie date.',
                ]),
            ],
            'states' => [
                new StepView('1', $states['draft'], 'Vous notez l\'essentiel. Tout reste modifiable.', 'tone-draft'),
                new StepView('2', $states['preparation'], 'Vous montez le dossier. Tout reste modifiable.', 'tone-preparation'),
                new StepView('3', $states['submitted'], 'Vous avez envoyé le dossier au financeur, en dehors de la plateforme. Il faut avoir choisi un programme de financement. Les informations du projet ne sont plus modifiables.', 'tone-submitted'),
                new StepView('4', $states['evaluation'], 'Le financeur examine le dossier.', 'tone-evaluation'),
                new StepView('5', $states['accepted'] . ' ou ' . mb_strtolower($states['refused']), 'Vous notez la décision du financeur. Pour un refus, vous en indiquez les causes.', 'tone-accepted'),
            ],
            'submitted' => $states['submitted'],
            'needs'     => array_map(fn(string $need) => new ElementView('li', $need), array_values(HelpRequest::NEEDS)),
            'callsUrl'  => Url::to('call', 'open'),
            'invite'    => $this->loggedIn ? [] : new InviteBandView(),
        ]);
    }
}
