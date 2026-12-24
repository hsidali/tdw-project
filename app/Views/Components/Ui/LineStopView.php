<?php
declare(strict_types=1);

namespace App\Views\Components\Ui;

use App\Core\View;
use App\Views\Components\Form\AttributeView;

/** One stop of a ProjectLineView. */
final class LineStopView extends View
{
    /** @param int $side -1 before the current state, 0 on it, 1 after it */
    public function __construct(private string $label, private string $state, private int $side, private ?string $day)
    {
    }

    public function render(): string
    {
        return $this->fill('<li class="route-stop {{class}}"{{current}}><span class="route-dot" aria-hidden="true"></span><span class="route-name">{{label}}</span><span class="route-date">{{day}}</span></li>', [
            'class'   => $this->side > 0 ? 'route-todo' : 'tone-' . $this->state . ($this->side === 0 ? ' route-now' : ''),
            'current' => $this->side === 0 ? new AttributeView('aria-current', 'step') : [],
            'label'   => $this->label,
            'day'     => $this->day === null ? [] : new DateView($this->day),
        ]);
    }
}
