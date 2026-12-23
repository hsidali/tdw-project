<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/** One figure of the dashboard. $figure is its name in the JSON; the script writes the value. */
final class StatCardView extends View
{
    public function __construct(private string $figure, private string $label, private string $hint)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<li class="stat-card"><span class="stat-label">{{label}}</span><span class="stat-value" data-figure="{{figure}}">…</span><span class="stat-hint">{{hint}}</span></li>
HTML, ['figure' => $this->figure, 'label' => $this->label, 'hint' => $this->hint]);
    }
}
