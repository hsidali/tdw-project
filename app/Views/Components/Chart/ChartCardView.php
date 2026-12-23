<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/**
 * The empty frame of one chart: title, note, canvas and "Voir les chiffres".
 * assets/js/dashboard.js finds it by its id, draws the chart and writes the
 * same numbers in a table, for those who cannot read the drawing.
 */
final class ChartCardView extends View
{
    /** @param bool|null $national null for a chart always shown; otherwise it only makes sense nationwide, and this says whether we are */
    public function __construct(
        private string $id,
        private string $title,
        private string $note,
        private bool $wide = false,
        private ?bool $national = null,
    ) {
    }

    public function render(): string
    {
        $attributes = $this->national === null ? [] : [new AttributeView('data-national-only', true)];
        if ($this->national === false) {
            $attributes[] = new AttributeView('hidden', true);
        }
        return $this->fill(<<<'HTML'
<section class="{{class}}" id="{{id}}" aria-labelledby="{{id}}-title"{{attributes}}>
    <h2 class="h5" id="{{id}}-title">{{title}}</h2>
    <p class="small text-body-secondary">{{note}}</p>
    <div class="chart-box"><canvas role="img" aria-label="{{title}}"></canvas></div>
    <p class="chart-empty" hidden>Aucune donnée pour cette sélection.</p>
    <details class="chart-numbers"><summary>Voir les chiffres</summary><div class="table-responsive"></div></details>
</section>
HTML, [
            'id' => $this->id, 'title' => $this->title, 'note' => $this->note, 'attributes' => $attributes,
            'class' => 'chart-card' . ($this->wide ? ' chart-card-wide' : ''),
        ]);
    }
}
