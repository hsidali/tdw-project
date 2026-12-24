<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/**
 * The empty card of one chart: title, note, optional switches, and a button
 * that shows the numbers as a table instead of the drawing.
 * assets/js/charts.js finds it by its id and fills it.
 */
final class ChartCardView extends View
{
    /**
     * @param string             $column   Bootstrap column of the card, such as 'col-lg-6'
     * @param array<int, View>   $switches what stands above the chart: its SwitchViews, or the rates it draws
     * @param bool               $legend   true for a list beside the chart instead of the chart's own legend
     */
    public function __construct(
        private string $id,
        private string $title,
        private string $note,
        private string $column = 'col-lg-6',
        private array $switches = [],
        private bool $legend = false,
    ) {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="{{column}}">
    <section class="card chart-card h-100" id="{{id}}" aria-labelledby="{{id}}-title">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-3">
                <h2 class="chart-title" id="{{id}}-title">{{title}}</h2>
                <button type="button" class="btn btn-sm btn-light chart-toggle" aria-pressed="false" aria-label="Tableau : {{title}}">Tableau</button>
            </div>
            <p class="chart-note">{{note}}</p>
            <div class="d-flex flex-wrap gap-2 chart-switches">{{switches}}</div>
            <div class="chart-area{{legendClass}}">
                <div class="chart-box"><canvas role="img" aria-label="{{title}}"></canvas></div>
                {{legend}}
            </div>
            <div class="chart-table table-responsive" hidden></div>
            <p class="chart-empty" hidden>Aucune donnée pour cette sélection.</p>
        </div>
    </section>
</div>
HTML, [
            'id' => $this->id, 'title' => $this->title, 'note' => $this->note, 'column' => $this->column, 'switches' => $this->switches,
            'legendClass' => $this->legend ? ' chart-area-legend' : '',
            'legend' => $this->legend ? new ChartLegendView() : [],
        ]);
    }
}
