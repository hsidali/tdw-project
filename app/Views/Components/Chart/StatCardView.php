<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/**
 * One count of the dashboard. $figure is its name in the JSON; the script
 * writes the value. $tone is the colour the charts give to the same thing.
 */
final class StatCardView extends View
{
    public function __construct(private string $figure, private string $label, private string $hint, private string $tone)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="col"><div class="card stat-card h-100 tone-{{tone}}"><div class="card-body">
    <span class="stat-label">{{label}}</span><span class="stat-value" data-figure="{{figure}}">…</span><span class="stat-hint">{{hint}}</span>
</div></div></div>
HTML, ['figure' => $this->figure, 'label' => $this->label, 'hint' => $this->hint, 'tone' => $this->tone]);
    }
}
