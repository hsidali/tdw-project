<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Chart\ChartCardView;
use App\Views\Components\Chart\RateCardView;
use App\Views\Components\Chart\StatCardView;
use App\Views\Components\Chart\SwitchView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\PageHeaderView;

/**
 * The dashboard: the choice of institution and year, the counts, the
 * rates and the empty charts. assets/js/dashboard.js fills them from the three JSON addresses
 * written on the form.
 */
final class DashboardView extends View
{
    /**
     * @param array<int, string>|null $institutions  the choices, or null for a manager (their institution only)
     * @param array<int, string>      $years
     */
    public function __construct(
        private ?array $institutions,
        private ?int $institutionId,
        private array $years,
        private ?int $year,
    ) {
    }

    public function render(): string
    {
        $fields = [new SelectFieldView('year', 'Année', $this->years, $this->year === null ? null : (string) $this->year, required: false, placeholder: 'Toutes')];
        if ($this->institutions !== null) {
            array_unshift($fields, new SelectFieldView(
                'institution', 'Portée', $this->institutions, $this->institutionId === null ? null : (string) $this->institutionId, required: false, placeholder: 'Tout le pays',
            ));
        }

        return $this->fill(<<<'HTML'
<div class="d-lg-flex justify-content-between align-items-end gap-4">
    {{header}}
    <form id="dashboard-form" class="dashboard-form" method="get" action="index.php" data-figures-url="{{figuresUrl}}" data-breakdowns-url="{{breakdownsUrl}}" data-partners-url="{{partnersUrl}}">
        <input type="hidden" name="controller" value="dashboard">
        <input type="hidden" name="action" value="index">
        {{fields}}
    </form>
</div>
<noscript><p class="alert alert-info">Le tableau de bord a besoin de JavaScript pour dessiner ses graphiques.</p></noscript>
<p class="alert alert-danger" id="chart-error" role="alert" hidden>Les statistiques n'ont pas pu être chargées. Réessayez dans un instant.</p>
<div id="dashboard" aria-live="polite">
    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-3">{{counts}}</div>
    <div class="row g-3 mb-3">{{rates}}</div>
</div>
<div class="row g-3">{{charts}}</div>
<script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
<script src="assets/js/charts.js" defer></script>
<script src="assets/js/dashboard.js" defer></script>
HTML, [
            'header' => new PageHeaderView(
                $this->institutions === null ? 'Tableau de bord de l\'établissement' : 'Tableau de bord',
                'Chaque événement compte dans l\'année où il a eu lieu. Les projets archivés sont comptés.',
            ),
            'figuresUrl'    => Url::to('dashboard', 'figures'),
            'breakdownsUrl' => Url::to('dashboard', 'breakdowns'),
            'partnersUrl'   => Url::to('dashboard', 'partners'),
            'fields' => $fields,
            'counts' => [
                new StatCardView('intentions', 'Intentions', 'par date de création', 'intentions'),
                new StatCardView('drafts', 'Jamais soumis', 'brouillon ou préparation, par date de création', 'drafts'),
                new StatCardView('submitted', 'Soumis', 'par date de soumission', 'submitted'),
                new StatCardView('pending', 'En attente', 'de décision, par date de soumission', 'submitted'),
                new StatCardView('accepted', 'Acceptés', 'par date de décision', 'accepted'),
                new StatCardView('refused', 'Refusés', 'par date de décision', 'refused'),
            ],
            'rates' => [
                new RateCardView('conversion_rate', 'Taux de conversion', 'Intentions de la période dont le projet a été soumis.', 'intentions'),
                new RateCardView('acceptance_rate', 'Taux d\'acceptation', 'Projets acceptés parmi ceux qui ont reçu une décision.', 'accepted'),
            ],
            'charts' => [
                new ChartCardView('chart-funnel', 'De l\'intention à la décision', 'Combien ont atteint chaque étape. Un projet peut être déclaré sans intention, ou sauter une étape.', 'col-lg-7'),
                new ChartCardView('chart-states', 'Projets par état', 'État actuel des projets.', 'col-lg-5', legend: true),
                new ChartCardView('chart-years', 'Activité par année', 'Toutes les années, quelle que soit celle choisie.'),
                new ChartCardView('chart-trend', 'Évolution des taux', 'Une année sans intention ou sans décision n\'a pas de taux.'),
                new ChartCardView('chart-breakdown', 'Répartition', 'Les 10 premiers ; le tableau les donne tous.', 'col-lg-7', [
                    new SwitchView('group', 'Répartir par', ['programs' => 'Programme', 'institutions' => 'Établissement', 'regions' => 'Région'], ['institutions', 'regions']),
                    new SwitchView('measure', 'Compter', ['states' => 'Projets', 'intentions' => 'Intentions', 'submitted' => 'Soumissions']),
                ]),
                new ChartCardView('chart-partners', 'Partenaires', 'Partenaires différents, dans l\'année de création du projet. Les 10 premiers ; le tableau les donne tous.', 'col-lg-5', [
                    new SwitchView('group', 'Répartir par', ['countries' => 'Pays', 'regions' => 'Région'], ['regions']),
                ]),
            ],
        ]);
    }
}
