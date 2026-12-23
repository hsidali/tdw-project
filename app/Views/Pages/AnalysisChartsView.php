<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Models\FailureAnalysis;
use App\Views\Components\Chart\ChartCardView;
use App\Views\Components\Chart\StatCardView;
use App\Views\Components\Chart\SwitchView;

/** The empty cards and charts of the analysis. assets/js/analysis.js fills them. */
final class AnalysisChartsView extends View
{
    public function __construct(private bool $national)
    {
    }

    public function render(): string
    {
        $groups = ['programs' => 'Programme'] + ($this->national ? ['institutions' => 'Établissement'] : []);
        return $this->fill(<<<'HTML'
<noscript><p class="alert alert-info">Cette page a besoin de JavaScript pour dessiner ses graphiques.</p></noscript>
<p class="alert alert-danger" id="chart-error" role="alert" hidden>Les statistiques n'ont pas pu être chargées. Réessayez dans un instant.</p>
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">{{cases}}</div>
<div class="row g-3">{{charts}}</div>
<script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
<script src="assets/js/charts.js" defer></script>
<script src="assets/js/analysis.js" defer></script>
HTML, [
            'cases' => [
                new StatCardView('abandonment', 'Intentions abandonnées', 'par date d\'abandon', 'intentions'),
                new StatCardView('archived_without_reason', 'Archivées sans motif', 'intentions jamais abandonnées, par date d\'archivage', 'unexplained'),
                new StatCardView('non_submission', 'Archivés sans soumission', 'projets en brouillon ou en préparation, par date d\'archivage', 'drafts'),
                new StatCardView('refusal', 'Projets refusés', 'par date de décision', 'refused'),
            ],
            'charts' => [
                new ChartCardView('chart-abandonment', 'Pourquoi les intentions sont abandonnées', 'Causes de la plus à la moins fréquente.'),
                new ChartCardView('chart-non_submission', 'Pourquoi les projets ne sont pas soumis', 'Causes données à l\'archivage d\'un brouillon ou d\'un projet en préparation.'),
                new ChartCardView('chart-refusal', 'Pourquoi les projets sont refusés', 'Causes de la plus à la moins fréquente.'),
                new ChartCardView('chart-intentions', 'Intentions abandonnées ou archivées', 'Une intention archivée sans être abandonnée n\'a pas de cause connue.', legend: true),
                new ChartCardView('chart-comparison', 'Comparer les causes', 'Combien de fois chaque cause a été donnée. Les 10 premiers ; le tableau les donne tous.', 'col-12', [
                    new SwitchView('group', 'Comparer par', $groups, ['institutions']),
                    new SwitchView('context', 'Contexte', ['all' => 'Tout'] + FailureAnalysis::CONTEXTS),
                ]),
                new ChartCardView('chart-needs', 'Besoins d\'aide', 'Demandes par besoin et par état, à la date de la demande.', 'col-12'),
            ],
        ]);
    }
}
