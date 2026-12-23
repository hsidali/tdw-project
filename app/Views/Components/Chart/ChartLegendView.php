<?php
declare(strict_types=1);

namespace App\Views\Components\Chart;

use App\Core\View;

/** The list beside a chart: colour, name, number and share, written by the script. */
final class ChartLegendView extends View
{
    public function render(): string
    {
        return '<ul class="chart-legend list-unstyled mb-0"></ul>';
    }
}
