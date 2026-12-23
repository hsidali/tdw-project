<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/** One rate of the dashboard, with a bar from 0 to 100 %. Filled by the script, like StatCardView. */
final class RateCardView extends View
{
    public function __construct(private string $figure, private string $label, private string $hint, private string $tone)
    {
    }

    public function render(): string
    {
        return $this->fill(<<<'HTML'
<div class="col-md-6"><div class="card rate-card h-100 tone-{{tone}}"><div class="card-body">
    <div class="d-flex justify-content-between align-items-baseline gap-3">
        <span class="stat-label">{{label}}</span><span class="stat-value" data-figure="{{figure}}">…</span>
    </div>
    <div class="progress" aria-hidden="true"><div class="progress-bar" data-rate-bar="{{figure}}"></div></div>
    <span class="stat-hint">{{hint}}</span>
</div></div></div>
HTML, ['figure' => $this->figure, 'label' => $this->label, 'hint' => $this->hint, 'tone' => $this->tone]);
    }
}
