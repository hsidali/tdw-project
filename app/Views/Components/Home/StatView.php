<?php
declare(strict_types=1);

namespace App\Views\Components\Home;

use App\Core\View;

/** One key figure of the home page: a big number and what it counts. */
final class StatView extends View
{
    public function __construct(private string $value, private string $label)
    {
    }

    public function render(): string
    {
        return $this->fill('<li class="stat"><span class="stat-value">{{value}}</span><span class="stat-label">{{label}}</span></li>', [
            'value' => $this->value, 'label' => $this->label,
        ]);
    }
}
