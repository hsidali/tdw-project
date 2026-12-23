<?php
declare(strict_types=1);

namespace App\Views\Pages;

use App\Core\Url;
use App\Core\View;
use App\Views\Components\Chart\SwitchView;
use App\Views\Components\Form\CheckboxFieldView;
use App\Views\Components\Ui\EmptyStateView;
use App\Views\Components\Ui\PageHeaderView;

/** The world map of collaborations: its controls and the frame that assets/js/map.js draws in. */
final class MapView extends View
{
    public function render(): string
    {
        return $this->fill(<<<'HTML'
<link rel="stylesheet" href="assets/vendor/leaflet/leaflet.css">
{{header}}
<noscript><p class="alert alert-info">La carte a besoin de JavaScript. La page « Partenaires » donne les mêmes collaborations dans un tableau.</p></noscript>
<p class="alert alert-danger" id="map-error" role="alert" hidden>Les données de la carte n'ont pas pu être chargées. Réessayez dans un instant.</p>
<div class="d-flex flex-wrap align-items-center gap-3 mb-3" id="map-controls">
    {{switch}}
    {{algeria}}
    <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="map-world" hidden>Tous les continents</button>
</div>
<div id="map-empty" hidden>{{empty}}</div>
<div id="map" class="world-map" role="region" aria-label="Carte des collaborations" data-places-url="{{placesUrl}}" data-country-url="{{countryUrl}}" data-partner-url="{{partnerUrl}}"></div>
<script src="assets/vendor/leaflet/leaflet.js" defer></script>
<script src="assets/js/map.js" defer></script>
HTML, [
            'header' => new PageHeaderView(
                'Carte des collaborations',
                'Cliquez sur un continent pour voir ses pays, puis sur un pays pour voir ses partenaires, les établissements algériens et les projets.',
            ),
            'switch'     => new SwitchView('count', 'Compter', ['partners' => 'Partenaires', 'projects' => 'Projets']),
            'algeria'    => new CheckboxFieldView('algeria', 'Montrer les partenaires algériens', false),
            'empty'      => new EmptyStateView('Aucune collaboration à montrer sur la carte.'),
            'placesUrl'  => Url::to('map', 'places'),
            'countryUrl' => Url::to('map', 'country'),
            'partnerUrl' => Url::to('map', 'partner'),
        ]);
    }
}
