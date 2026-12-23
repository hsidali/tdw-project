<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Chart\ChartCardView;
use App\Views\Components\Chart\StatCardView;
use App\Views\Components\Form\SelectFieldView;
use App\Views\Components\Ui\ElementView;
use App\Views\Components\Ui\PageHeaderView;

/**
 * The dashboard: the choice of institution and year, the cards and the empty
 * charts. assets/js/dashboard.js fills them from the three JSON addresses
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
        $national = $this->institutionId === null;
        $fields = [new SelectFieldView('year', 'Année', $this->years, $this->year === null ? null : (string) $this->year, required: false, placeholder: 'Toutes')];
        if ($this->institutions !== null) {
            array_unshift($fields, new SelectFieldView(
                'institution', 'Portée', $this->institutions, $national ? null : (string) $this->institutionId, required: false, placeholder: 'Tout le pays',
            ));
        }

        return $this->fill(<<<'HTML'
{{header}}
<form id="dashboard-form" method="get" action="index.php" data-figures-url="{{figuresUrl}}" data-breakdowns-url="{{breakdownsUrl}}" data-partners-url="{{partnersUrl}}">
    <input type="hidden" name="controller" value="dashboard">
    <input type="hidden" name="action" value="index">
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 gx-3">{{fields}}</div>
    <noscript><p class="alert alert-info">Le tableau de bord a besoin de JavaScript pour dessiner ses graphiques.</p></noscript>
</form>
<p class="alert alert-danger" id="dashboard-error" role="alert" hidden>Les statistiques n'ont pas pu être chargées. Réessayez dans un instant.</p>
<ul class="stat-cards list-unstyled" id="dashboard-cards" aria-live="polite">{{cards}}</ul>
<div class="chart-grid">{{charts}}</div>
<script src="assets/vendor/chartjs/chart.umd.min.js" defer></script>
<script src="assets/js/dashboard.js" defer></script>
HTML, [
            'header' => new PageHeaderView(
                $this->institutions === null ? 'Tableau de bord de l\'établissement' : 'Tableau de bord',
                'Chaque événement compte dans l\'année où il a eu lieu. Les projets archivés sont comptés.',
            ),
            'figuresUrl'    => Url::to('dashboard', 'figures'),
            'breakdownsUrl' => Url::to('dashboard', 'breakdowns'),
            'partnersUrl'   => Url::to('dashboard', 'partners'),
            'fields' => array_map(fn(View $field) => new ElementView('div', $field, 'col'), $fields),
            'cards'  => [
                new StatCardView('intentions', 'Intentions', 'par date de création'),
                new StatCardView('drafts', 'Jamais soumis', 'brouillons et préparations, par date de création'),
                new StatCardView('submitted', 'Projets soumis', 'par date de soumission'),
                new StatCardView('pending', 'En attente', 'soumis ou en évaluation, par date de soumission'),
                new StatCardView('accepted', 'Acceptés', 'par date de décision'),
                new StatCardView('refused', 'Refusés', 'par date de décision'),
                new StatCardView('conversion_rate', 'Taux de conversion', 'intentions de la période dont le projet a été soumis'),
                new StatCardView('acceptance_rate', 'Taux d\'acceptation', 'acceptés sur l\'ensemble des décisions'),
            ],
            'charts' => [
                new ChartCardView('chart-funnel', 'Parcours, de l\'intention à la décision', 'Projets ayant atteint chaque étape. Un projet peut être déclaré sans intention, ou sauter une étape.'),
                new ChartCardView('chart-states', 'Projets par état', 'État actuel, dans l\'année où le projet l\'a atteint (création, soumission ou décision).'),
                new ChartCardView('chart-years', 'Activité par année', 'Toutes les années, quelle que soit celle choisie.'),
                new ChartCardView('chart-trend', 'Évolution des taux', 'En pourcentage, toutes les années. Une année sans intention ou sans décision n\'a pas de taux.'),
                new ChartCardView('chart-programs', 'Par programme', 'Programme choisi pour l\'intention ou le projet.', wide: true),
                new ChartCardView('chart-institutions', 'Par établissement', 'Établissement du porteur au moment de la déclaration.', wide: true, national: $national),
                new ChartCardView('chart-regions', 'Par région', 'Région de l\'établissement.', national: $national),
                new ChartCardView('chart-partner-regions', 'Partenaires par région', 'Partenaires différents, par région des établissements avec qui ils travaillent, dans l\'année de création du projet.', national: $national),
                new ChartCardView('chart-partner-countries', 'Partenaires par pays', 'Partenaires différents, dans l\'année de création du projet.', wide: true),
            ],
        ]);
    }
}
