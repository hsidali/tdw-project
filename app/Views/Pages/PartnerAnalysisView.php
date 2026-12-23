<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\View;
use App\Views\Components\Chart\ChartCardView;
use App\Views\Components\Chart\StatCardView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\PageHeaderView;

/**
 * The partner analysis: filters, cards and charts that
 * assets/js/partner-analysis.js fills, then the ranking of the partners.
 */
final class PartnerAnalysisView extends View
{
    public function __construct(private bool $national, private View $filters, private View $ranking)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
{{header}}
{{filters}}
<noscript><p class="alert alert-info">Les graphiques de cette page ont besoin de JavaScript. Le classement s'affiche sans lui.</p></noscript>
<p class="alert alert-danger" id="chart-error" role="alert" hidden>Les statistiques n'ont pas pu être chargées. Réessayez dans un instant.</p>
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">{{counts}}</div>
<div class="row g-3 mb-4">{{charts}}</div>
{{title}}
<div id="table-results" aria-live="polite">{{ranking}}</div>
<script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
<script src="assets/js/charts.js" defer></script>
<script src="assets/js/partner-analysis.js" defer></script>
HTML, [
            'header' => new PageHeaderView(
                $this->national ? 'Partenaires et collaborations' : 'Partenaires de l\'établissement',
                'Une collaboration est la participation d\'un partenaire à un projet. Elle compte à la date de création du projet.',
            ),
            'filters' => $this->filters,
            'counts' => [
                new StatCardView('partners', 'Partenaires', 'présents dans au moins un projet', 'partners'),
                new StatCardView('total', 'Collaborations', 'un partenaire dans un projet', 'collaborations'),
                new StatCardView('submitted', 'Soumises', 'collaborations dont le projet a été soumis', 'submitted'),
                new StatCardView('accepted', 'Acceptées', 'collaborations dont le projet a été accepté', 'accepted'),
            ],
            'charts' => [
                new ChartCardView('chart-continents', 'Collaborations par continent', 'Selon ce que le projet est devenu.'),
                new ChartCardView('chart-countries', 'Collaborations par pays', 'Les 10 premiers ; le tableau les donne tous.'),
            ],
            'title' => new ElementView('h2', 'Partenaires les plus actifs', 'h5'),
            'ranking' => $this->ranking,
        ]);
    }
}
