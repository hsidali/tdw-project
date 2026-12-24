<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/** One rate of the dashboard, above the chart of the rates over the years: its colour is the one of its curve. Filled by the script, like StatCardView. */
final class RateCardView extends View
{
    public function __construct(private string $figure, private string $label, private string $hint, private string $tone)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="rate tone-{{tone}}">
    <span class="stat-label">{{label}}</span><span class="stat-value" data-figure="{{figure}}">…</span><span class="stat-hint">{{hint}}</span>
</div>
HTML, ['figure' => $this->figure, 'label' => $this->label, 'hint' => $this->hint, 'tone' => $this->tone]);
    }
}
